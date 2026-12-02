<?php

namespace Telonio\Application\BaseClasses;

use Telonio\Application\Entities\Studio;
use Telonio\Application\Entities\Utente;
use Telonio\Application\Enumerations\ModuloSuite;
use Telonio\Application\Exceptions\AutenticazioneRichiestaException;
use Telonio\Application\Exceptions\SessioneBloccataException;
use Telonio\Application\HelperClasses\BloccoSessione;
use Telonio\Application\Models\TokenAccessoModel;
use Telonio\Application\Models\UtenteModel;
use SismaFramework\Core\BaseClasses\BaseController;
use SismaFramework\Core\BaseClasses\BaseForm;
use SismaFramework\Core\Exceptions\AccessDeniedException;
use SismaFramework\Core\HelperClasses\Debugger;
use SismaFramework\Core\HelperClasses\Encryptor;
use SismaFramework\Core\HelperClasses\Session;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\HelperClasses\DataMapper;
use SismaFramework\Security\HttpClasses\RememberMeAuthentication;
use SismaFramework\Security\HttpClasses\SessionLock;

/**
 * Controller base delle aree riservate di tutti i moduli della suite:
 * richiede un utente autenticato, espone lo studio corrente (tenant) e
 * prepara le variabili del layout comune.
 */
abstract class SuiteController extends BaseController
{

    public const SESSIONE_UTENTE = 'utenteId';
    private const SESSIONE_MESSAGGI = 'messaggiFlash';

    protected Utente $utente;
    protected Studio $studio;

    public function __construct(DataMapper $dataMapper = new DataMapper(), ?Debugger $debugger = null)
    {
        parent::__construct($dataMapper, $debugger);
        $this->caricaUtente();
        $this->vars['utente'] = $this->utente;
        $this->vars['studio'] = $this->studio;
        $this->vars['moduli'] = ModuloSuite::cases();
        $this->vars['moduloAttivo'] = $this->getModulo();
        $this->vars['csrfToken'] = self::getCsrfToken();
        $this->vars['messaggiFlash'] = $this->estraiMessaggi();
        $this->vars['briciole'] = [];
    }

    private function caricaUtente(): void
    {
        if ((Session::hasItem(self::SESSIONE_UTENTE) === false) && ($this->ripristinaAccessoPersistente() === false)) {
            throw new AutenticazioneRichiestaException();
        }
        $utente = (new UtenteModel($this->dataMapper))->getEntityById((int) Session::getItem(self::SESSIONE_UTENTE));
        if (($utente instanceof Utente === false) || ($utente->attivo === false) || ($utente->studio->attivo === false)) {
            Session::unsetItem(self::SESSIONE_UTENTE);
            throw new AutenticazioneRichiestaException();
        }
        $this->utente = $utente;
        $this->studio = $utente->studio;
        $this->verificaBlocco();
    }

    /**
     * Con la sessione bloccata (per inattività o a mano) le aree riservate
     * rifiutano ogni richiesta: le pagine vanno allo sblocco, le chiamate
     * fetch ricevono 423. Altrimenti registra l'attività dell'utente.
     */
    private function verificaBlocco(): void
    {
        $request = new Request();
        $bloccoSessione = $this->creaBloccoSessione($request);
        $bloccoSessione->lockIfIdleFor($this->utente->bloccoInattivita->getSecondi());
        if ($bloccoSessione->isLocked() === false) {
            $bloccoSessione->registerActivity();
            return;
        }
        if ($bloccoSessione->getSecondsSinceLock() > BloccoSessione::DURATA_MASSIMA_SECONDI) {
            Session::unsetItem(self::SESSIONE_UTENTE);
            Session::end();
            throw new AutenticazioneRichiestaException();
        }
        $richiestaFetch = BloccoSessione::isRichiestaFetch($request);
        if (($richiestaFetch === false) && (($request->server['REQUEST_METHOD'] ?? 'GET') === 'GET')) {
            Session::setItem(BloccoSessione::SESSIONE_RITORNO, BloccoSessione::percorsoInterno($request->server['REQUEST_URI'] ?? null));
        }
        throw new SessioneBloccataException($richiestaFetch);
    }

    protected function creaBloccoSessione(Request $request): SessionLock
    {
        return BloccoSessione::crea($request, $this->dataMapper);
    }

    /**
     * Senza sessione (scaduta, o persa con il riavvio del server) ricostruisce
     * l'accesso dal cookie dell'accesso persistente, se c'è: l'utente resta
     * sulla pagina richiesta invece di tornare al login.
     */
    private function ripristinaAccessoPersistente(): bool
    {
        $request = new Request();
        if (array_key_exists(\Config\REMEMBER_ME_COOKIE_NAME, $request->cookie) === false) {
            return false;
        }
        return self::ripristinaAccesso($this->creaAccessoPersistente($request), $this->dataMapper);
    }

    protected function creaAccessoPersistente(Request $request): RememberMeAuthentication
    {
        $accessoPersistente = new RememberMeAuthentication($request);
        $accessoPersistente->setRememberMeModelInterface(new TokenAccessoModel($this->dataMapper));
        return $accessoPersistente;
    }

    /**
     * Ricostruisce l'accesso dal cookie dell'accesso persistente; il model
     * dei token deve essere già impostato.
     */
    public static function ripristinaAccesso(RememberMeAuthentication $accessoPersistente, DataMapper $dataMapper): bool
    {
        if ($accessoPersistente->checkRememberMe($dataMapper) === false) {
            return false;
        }
        $utente = $accessoPersistente->getAuthenticableInterface();
        self::avviaSessione($utente, $dataMapper);
        if ($utente->bloccoInattivita->isAttivo()) {
            // Il cookie si usa solo se la sessione non c'è più (inattività
            // oltre la durata della sessione, riavvio del server): con il
            // blocco attivo l'accesso ricostruito parte bloccato, altrimenti
            // aspettare la scadenza della sessione aggirerebbe il blocco.
            BloccoSessione::crea(new Request(), $dataMapper)->lock();
        }
        return true;
    }

    public static function avviaSessione(Utente $utente, DataMapper $dataMapper): void
    {
        $utente->ultimoAccesso = new SismaDateTime();
        $dataMapper->save($utente);
        Session::setItem(self::SESSIONE_UTENTE, $utente->id);
    }

    /**
     * Revoca l'accesso persistente dell'utente su tutti i dispositivi (cambio
     * della password, disattivazione). Con $mantieniQuestoDispositivo il
     * dispositivo corrente, se era ricordato, riceve un token nuovo: serve
     * quando l'utente cambia la propria password.
     */
    protected function revocaAccessoPersistente(RememberMeAuthentication $accessoPersistente, Utente $utente, Request $request, bool $mantieniQuestoDispositivo = false): void
    {
        $accessoPersistente->setRememberMeModelInterface(new TokenAccessoModel($this->dataMapper));
        $accessoPersistente->forgetAll($utente, $this->dataMapper);
        if ($mantieniQuestoDispositivo && array_key_exists(\Config\REMEMBER_ME_COOKIE_NAME, $request->cookie)) {
            $accessoPersistente->remember($utente, $this->dataMapper);
        }
    }

    abstract protected function getModulo(): ?ModuloSuite;

    public static function getCsrfToken(): string
    {
        if (Session::hasItem(\Config\CSRF_TOKEN_KEY) === false) {
            Session::setItem(\Config\CSRF_TOKEN_KEY, Encryptor::getSimpleRandomToken());
        }
        return Session::getItem(\Config\CSRF_TOKEN_KEY);
    }

    protected function verificaCsrf(Request $request): void
    {
        $token = $request->input[\Config\CSRF_TOKEN_KEY] ?? null;
        if ((is_string($token) === false) || (hash_equals(self::getCsrfToken(), $token) === false)) {
            throw new AccessDeniedException('Token di sicurezza non valido');
        }
    }

    /**
     * Gestisce la richiesta per uno o più form della stessa pagina e indica
     * se sono stati inviati e sono tutti validi. Tutti i form vengono
     * validati, così da mostrare in un'unica volta tutti gli errori. Ogni
     * form riceve una copia della richiesta: le normalizzazioni fatte da un
     * form (injectRequest) non si riflettono sugli altri.
     */
    protected function isInvioValido(Request $request, BaseForm ...$forms): bool
    {
        foreach ($forms as $form) {
            $form->handleRequest(clone $request);
        }
        if ($forms[0]->isSubmitted() === false) {
            return false;
        }
        $this->verificaCsrf($request);
        $validi = true;
        foreach ($forms as $form) {
            $validi = $form->isValid() && $validi;
        }
        return $validi;
    }

    protected function aggiungiMessaggio(string $testo, string $tipo = 'success'): void
    {
        $messaggi = Session::hasItem(self::SESSIONE_MESSAGGI) ? Session::getItem(self::SESSIONE_MESSAGGI, true) : [];
        $messaggi[] = ['testo' => $testo, 'tipo' => $tipo];
        Session::setItem(self::SESSIONE_MESSAGGI, $messaggi, true);
    }

    private function estraiMessaggi(): array
    {
        if (Session::hasItem(self::SESSIONE_MESSAGGI) === false) {
            return [];
        }
        $messaggi = Session::getItem(self::SESSIONE_MESSAGGI, true);
        Session::unsetItem(self::SESSIONE_MESSAGGI);
        return $messaggi;
    }
}

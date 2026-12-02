<?php

namespace Telonio\Application\Controllers;

use Telonio\Application\BaseClasses\SuiteController;
use Telonio\Application\Entities\Utente;
use Telonio\Application\HelperClasses\BloccoSessione;
use Telonio\Application\Models\PasswordModel;
use Telonio\Application\Models\TokenAccessoModel;
use Telonio\Application\Models\UtenteModel;
use SismaFramework\Core\BaseClasses\BaseController;
use SismaFramework\Core\Enumerations\ResponseType;
use SismaFramework\Core\HelperClasses\Session;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Core\HttpClasses\Response;
use SismaFramework\Security\Enumerations\SessionUnlockResult;
use SismaFramework\Security\HttpClasses\RememberMeAuthentication;
use SismaFramework\Security\HttpClasses\SessionLock;

/**
 * Blocco della sessione per inattività o a mano (SessionLock di
 * SismaFramework): stato, segnale di attività, blocco e sblocco con la
 * password. Non estende SuiteController, che con la sessione bloccata
 * rifiuterebbe proprio queste richieste.
 */
class BloccoController extends BaseController
{

    /**
     * Stato del blocco, chiesto dalla patina quando la pagina torna visibile.
     */
    public function stato(SessionLock $bloccoSessione): Response
    {
        $utente = $this->caricaUtente();
        if (($utente === null) || $this->chiudiSeBloccoScaduto($bloccoSessione)) {
            return $this->rispostaNonAutenticato();
        }
        $bloccoSessione->lockIfIdleFor($utente->bloccoInattivita->getSecondi());
        return $this->rispostaStato($utente, $bloccoSessione->isLocked());
    }

    /**
     * Segnale di attività reale dell'utente (al massimo uno al minuto): tiene
     * allineato il blocco per inattività del server con l'uso della pagina.
     * Con la sessione bloccata non registra attività, ma tiene viva la
     * sessione fino alla durata massima del blocco.
     */
    public function attivita(Request $request, SessionLock $bloccoSessione): Response
    {
        if ($this->isCsrfValido($request) === false) {
            return $this->render->generateJson(['esito' => 'csrf'], ResponseType::httpForbidden);
        }
        $utente = $this->caricaUtente();
        if (($utente === null) || $this->chiudiSeBloccoScaduto($bloccoSessione)) {
            return $this->rispostaNonAutenticato();
        }
        $bloccoSessione->lockIfIdleFor($utente->bloccoInattivita->getSecondi());
        if ($bloccoSessione->isLocked() === false) {
            $bloccoSessione->registerActivity();
        }
        return $this->rispostaStato($utente, $bloccoSessione->isLocked());
    }

    public function blocca(Request $request, SessionLock $bloccoSessione, RememberMeAuthentication $accessoPersistente): Response
    {
        $richiestaFetch = BloccoSessione::isRichiestaFetch($request);
        $utente = $this->caricaUtente();
        if ($utente === null) {
            return $richiestaFetch ? $this->rispostaNonAutenticato() : $this->router->redirect('auth/login');
        }
        if (($request->server['REQUEST_METHOD'] !== 'POST') || ($this->isCsrfValido($request) === false)) {
            return $richiestaFetch ? $this->render->generateJson(['esito' => 'csrf'], ResponseType::httpForbidden) : $this->router->redirect('home/index');
        }
        $bloccoSessione->lock();
        if (($utente->bloccoInattivita->isAttivo() === false) && array_key_exists(\Config\REMEMBER_ME_COOKIE_NAME, $request->cookie)) {
            // Senza blocco per inattività l'accesso ricostruito dal cookie non
            // parte bloccato: se la sessione scadesse mentre è bloccata, il
            // cookie la riaprirebbe sbloccata. Il token viene revocato e
            // riemesso allo sblocco.
            $accessoPersistente->setRememberMeModelInterface(new TokenAccessoModel($this->dataMapper));
            $accessoPersistente->forget($this->dataMapper);
            Session::setItem(BloccoSessione::SESSIONE_RICORDATO, true);
        }
        if ($richiestaFetch) {
            return $this->rispostaStato($utente, true);
        }
        Session::setItem(BloccoSessione::SESSIONE_RITORNO, BloccoSessione::percorsoInterno(parse_url((string) ($request->server['HTTP_REFERER'] ?? ''), PHP_URL_PATH)));
        return $this->router->redirect('blocco/sblocca');
    }

    public function sblocca(Request $request, SessionLock $bloccoSessione, RememberMeAuthentication $accessoPersistente): Response
    {
        $richiestaFetch = BloccoSessione::isRichiestaFetch($request);
        $utente = $this->caricaUtente();
        if (($utente === null) || $this->chiudiSeBloccoScaduto($bloccoSessione)) {
            return $richiestaFetch ? $this->rispostaNonAutenticato() : $this->router->redirect('auth/login');
        }
        $accessoPersistente->setRememberMeModelInterface(new TokenAccessoModel($this->dataMapper));
        $bloccoSessione->lockIfIdleFor($utente->bloccoInattivita->getSecondi());
        if ($bloccoSessione->isLocked() === false) {
            return $richiestaFetch ? $this->render->generateJson(['esito' => 'sbloccata']) : $this->tornaAllaPagina();
        }
        $this->vars['errore'] = null;
        if ($request->server['REQUEST_METHOD'] === 'POST') {
            $bloccoSessione->setPasswordModelInterface(new PasswordModel($this->dataMapper));
            switch ($bloccoSessione->unlock($utente)) {
                case SessionUnlockResult::unlocked:
                    if (Session::hasItem(BloccoSessione::SESSIONE_RICORDATO)) {
                        Session::unsetItem(BloccoSessione::SESSIONE_RICORDATO);
                        $accessoPersistente->remember($utente, $this->dataMapper);
                    }
                    return $richiestaFetch ? $this->render->generateJson(['esito' => 'sbloccata']) : $this->tornaAllaPagina();
                case SessionUnlockResult::attemptsExhausted:
                    $accessoPersistente->forget($this->dataMapper);
                    Session::end();
                    return $richiestaFetch ? $this->render->generateJson(['esito' => 'uscita'], ResponseType::httpUnauthorized) : $this->router->redirect('auth/login');
                case SessionUnlockResult::invalidCsrfToken:
                    if ($richiestaFetch) {
                        return $this->render->generateJson(['esito' => 'csrf'], ResponseType::httpForbidden);
                    }
                    $this->vars['errore'] = 'csrf';
                    break;
                case SessionUnlockResult::wrongPassword:
                    if ($richiestaFetch) {
                        return $this->render->generateJson(['esito' => 'errata', 'tentativiRimasti' => $bloccoSessione->getRemainingAttempts()]);
                    }
                    $this->vars['errore'] = 'password';
                    break;
            }
        }
        $this->vars['utente'] = $utente;
        $this->vars['tentativiRimasti'] = $bloccoSessione->getRemainingAttempts();
        $this->vars['csrfToken'] = SuiteController::getCsrfToken();
        return $this->render->generateView('blocco/sblocca', $this->vars, ($this->vars['errore'] === null) ? ResponseType::httpOk : ResponseType::httpBadRequest);
    }

    private function caricaUtente(): ?Utente
    {
        if (Session::hasItem(SuiteController::SESSIONE_UTENTE) === false) {
            return null;
        }
        $utente = (new UtenteModel($this->dataMapper))->getEntityById((int) Session::getItem(SuiteController::SESSIONE_UTENTE));
        if (($utente instanceof Utente === false) || ($utente->attivo === false) || ($utente->studio->attivo === false)) {
            return null;
        }
        return $utente;
    }

    /**
     * Oltre la durata massima del blocco la sessione viene chiusa.
     */
    private function chiudiSeBloccoScaduto(SessionLock $bloccoSessione): bool
    {
        if (($bloccoSessione->getSecondsSinceLock() ?? 0) <= BloccoSessione::DURATA_MASSIMA_SECONDI) {
            return false;
        }
        Session::unsetItem(SuiteController::SESSIONE_UTENTE);
        Session::end();
        return true;
    }

    private function isCsrfValido(Request $request): bool
    {
        $token = $request->input[\Config\CSRF_TOKEN_KEY] ?? null;
        return is_string($token) && hash_equals(SuiteController::getCsrfToken(), $token);
    }

    private function tornaAllaPagina(): Response
    {
        $ritorno = BloccoSessione::percorsoInterno(Session::hasItem(BloccoSessione::SESSIONE_RITORNO) ? Session::getItem(BloccoSessione::SESSIONE_RITORNO) : null);
        Session::unsetItem(BloccoSessione::SESSIONE_RITORNO);
        return $this->router->redirect(ltrim($ritorno, '/'));
    }

    private function rispostaStato(Utente $utente, bool $bloccata): Response
    {
        return $this->render->generateJson([
                    'autenticato' => true,
                    'bloccato' => $bloccata,
                    'minuti' => $utente->bloccoInattivita->value,
        ]);
    }

    private function rispostaNonAutenticato(): Response
    {
        return $this->render->generateJson(['autenticato' => false], ResponseType::httpUnauthorized);
    }
}

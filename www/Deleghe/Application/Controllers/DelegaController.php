<?php

namespace Deleghe\Application\Controllers;

use Anagrafica\Application\Entities\Soggetto;
use Anagrafica\Application\Enumerations\TipoRecapito;
use Anagrafica\Application\Models\ContoCorrenteModel;
use Anagrafica\Application\Models\RecapitoModel;
use Deleghe\Application\BaseClasses\DelegheController;
use Deleghe\Application\Entities\Delega;
use Deleghe\Application\Entities\Ravvedimento;
use Deleghe\Application\Entities\SanzioneCivile;
use Deleghe\Application\Entities\Versamento;
use Deleghe\Application\Enumerations\CanaleConsegna;
use Deleghe\Application\Enumerations\CanalePagamento;
use Deleghe\Application\Enumerations\CodiceIdentificativo;
use Deleghe\Application\Enumerations\ModelloF24;
use Deleghe\Application\Enumerations\SezioneF24;
use Deleghe\Application\Enumerations\StatoDelega;
use Deleghe\Application\Enumerations\TabellaF24;
use Deleghe\Application\Exceptions\DelegaNonModificabileException;
use Deleghe\Application\Forms\DelegaForm;
use Deleghe\Application\Models\CodiceTabellaF24Model;
use Deleghe\Application\Models\CreditoModel;
use Deleghe\Application\Models\DelegaModel;
use Deleghe\Application\Models\RavvedimentoModel;
use Deleghe\Application\Models\SanzioneCivileModel;
use Deleghe\Application\Models\VersamentoModel;
use Deleghe\Application\Services\CalcoloRavvedimento;
use Deleghe\Application\Services\CambioStatoDelega;
use Deleghe\Application\Services\CalcoloSanzioniCivili;
use Deleghe\Application\Services\Compensazioni;
use Deleghe\Application\Services\ControlloDelega;
use Deleghe\Application\Services\CopiaVersamenti;
use Deleghe\Application\Services\DatiContribuente;
use Deleghe\Application\Services\EsitoControllo;
use Deleghe\Application\Services\GenerazioneDeleghe;
use Deleghe\Application\Services\MessaggioDelega;
use Deleghe\Application\Services\ModelloCompilato;
use Deleghe\Application\Services\RavvedimentoService;
use Deleghe\Application\Services\SanzioniCiviliService;
use Deleghe\Application\Services\Stampa\ModuloUfficialeF24;
use Deleghe\Application\Services\Stampa\PdfF24;
use Telonio\Application\Enumerations\TipoCasellaPosta;
use Telonio\Application\Services\Posta\InvioPosta;
use Telonio\Application\Services\Posta\InvioPostaException;
use Telonio\Application\Services\Posta\Messaggio;
use SismaFramework\Core\Enumerations\ResponseType;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Core\HttpClasses\Response;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\HelperClasses\DataMapper;

/**
 * Deleghe F24 del contribuente: generazione dai versamenti da versare,
 * testata, compensazioni, cambi di stato, stampa del modello, PDF e invio al
 * cliente per e-mail o PEC. Le deleghe si raggiungono dalla scheda del
 * contribuente (ContribuenteController).
 */
class DelegaController extends DelegheController
{

    /**
     * Origini dei versamenti calcolati nella delega: eliminando la delega si
     * eliminano con il loro calcolo, gli altri versamenti tornano da versare.
     */
    private const ORIGINI_DELEGA = [Ravvedimento::ORIGINE, SanzioneCivile::ORIGINE];
    private const MASSIMO_ELENCO = 500;
    private const MASSIMO_STAMPA = 100;
    private const MASSIMO_INVIO = 50;
    private const TEMPO_MASSIMO_INVIO = 25;
    private const REGOLA_PEC_O_EMAIL = 'PE';

    public function index(): Response
    {
        return $this->router->redirect('contribuente/index');
    }

    /**
     * Nuova delega del contribuente per la data scelta: vi entrano subito i
     * versamenti da versare con quella data spuntati nel form (di default
     * tutti) che il modello ammette e, a richiesta, le compensazioni con i
     * crediti disponibili.
     */
    public function create(Request $request, Soggetto $soggetto, string $scadenza = ''): Response
    {
        $this->autorizzaSoggetto($soggetto);
        $delega = new Delega($this->dataMapper);
        $delega->studio = $this->studio;
        $delega->soggetto = $soggetto;
        $delega->scadenza = self::leggiData($scadenza) ?? self::prossimaScadenza();
        $form = new DelegaForm($delega);
        if ($this->isInvioValido($request, $form)) {
            $delega = $form->resolveEntity();
            $delega->contoAddebito ??= (new ContoCorrenteModel($this->dataMapper))->getPredefinito($delega->soggetto);
            $primaTransazione = $this->dataMapper->startTransaction();
            $this->dataMapper->save($delega);
            // versamenti spuntati nell'elenco della data mostrata; se la data è stata cambiata nel form
            // l'elenco non vale per la nuova data: i versamenti si scelgono dalla delega ("Aggiungi alla delega")
            $idScelti = array_map('intval', (array) ($request->input['versamenti'] ?? []));
            $dataCambiata = ($request->input['dataElenco'] ?? '') !== $delega->scadenza->format('Y-m-d');
            $daVersare = $dataCambiata ? [] : array_values(array_filter((new VersamentoModel($this->dataMapper))->getDaVersare($soggetto, $delega->scadenza),
                                    fn(Versamento $versamento) => in_array($versamento->id, $idScelti, true)));
            $ammessi = array_filter($daVersare, fn(Versamento $versamento) => $delega->modello->ammetteSezione($versamento->sezione));
            (new GenerazioneDeleghe($this->dataMapper))->aggiungi($delega, $ammessi);
            $compensazioni = isset($request->input['compensa']) ? (new Compensazioni($this->dataMapper))->compensaAutomaticamente($delega) : [];
            $this->dataMapper->commitTransaction($primaTransazione);
            $messaggio = match (true) {
                $dataCambiata => 'Delega creata: i versamenti da versare del ' . $delega->scadenza->format('d/m/Y') . ', se ce ne sono, si scelgono con "Aggiungi alla delega".',
                count($ammessi) === 0 => 'Delega creata senza versamenti da versare: aggiungili nelle sezioni del modello.',
                default => 'Delega creata con ' . count($ammessi) . ' versamenti da versare del ' . $delega->scadenza->format('d/m/Y') . (count($compensazioni) > 0 ? ' e ' . count($compensazioni) . ' compensazioni' : '') . '.',
            };
            if (count($daVersare) > count($ammessi)) {
                $messaggio .= ' ' . (count($daVersare) - count($ammessi)) . ' versamenti scelti non sono previsti nel ' . $delega->modello->getLabel() . ': restano da versare.';
            }
            $this->aggiungiMessaggio($messaggio);
            return $this->vaiAllaDelega($delega);
        }
        $dateDaVersare = [];
        foreach ((new VersamentoModel($this->dataMapper))->getDaVersare($soggetto) as $versamento) {
            $data = $versamento->scadenza->format('Y-m-d');
            $dateDaVersare[$data] = ($dateDaVersare[$data] ?? 0) + 1;
        }
        $this->vars['dateDaVersare'] = $dateDaVersare;
        // elenco della data mostrata: di default tutti spuntati, dopo un invio con errori la scelta fatta
        $this->vars['dataElenco'] = $delega->scadenza->format('Y-m-d');
        $this->vars['versamentiData'] = (new VersamentoModel($this->dataMapper))->getDaVersare($soggetto, $delega->scadenza);
        $this->vars['idScelti'] = ($request->input['dataElenco'] ?? null) === $this->vars['dataElenco'] ? array_map('intval', (array) ($request->input['versamenti'] ?? []))
                : array_map(fn(Versamento $versamento) => $versamento->id, $this->vars['versamentiData']);
        $creditoModel = new CreditoModel($this->dataMapper);
        $this->vars['conCrediti'] = count(array_filter(iterator_to_array($creditoModel->getElenco($soggetto), false), fn($credito) => $creditoModel->getResiduo($credito) > 0)) > 0;
        $this->vars['pageTitle'] = 'Nuova delega F24';
        $this->impostaBricioleContribuente($soggetto, 'Nuova delega');
        return $this->generaVistaForm($form, $delega, true);
    }

    /**
     * Genera (o completa) le deleghe del contribuente per una data con i
     * versamenti da versare di quella data scelti nella scheda (tutti se il
     * form non indica la scelta); gli altri restano da versare.
     */
    public function genera(Request $request, Soggetto $soggetto): Response
    {
        $this->autorizzaSoggetto($soggetto);
        $this->verificaCsrf($request);
        $scadenza = self::leggiData((string) ($request->input['scadenza'] ?? ''));
        if ($scadenza === null) {
            $this->aggiungiMessaggio('Indicare la data di versamento.', 'danger');
            return $this->vaiAlContribuente($soggetto);
        }
        $idScelti = isset($request->input['scelta']) ? array_map('intval', (array) ($request->input['versamenti'] ?? [])) : null;
        if ($idScelti === []) {
            $this->aggiungiMessaggio('Scegliere almeno un versamento da mettere in delega.', 'warning');
            return $this->vaiAlContribuente($soggetto);
        }
        try {
            $deleghe = (new GenerazioneDeleghe($this->dataMapper))->genera($soggetto, $scadenza, isset($request->input['compensa']), $idScelti, ModelloF24::tryFrom((string) ($request->input['modello'] ?? '')));
        } catch (DelegaNonModificabileException | \InvalidArgumentException $errore) {
            $this->aggiungiMessaggio($errore->getMessage(), 'danger');
            return $this->vaiAlContribuente($soggetto);
        }
        if (count($deleghe) === 0) {
            $this->aggiungiMessaggio('Nessun versamento da versare il ' . $scadenza->format('d/m/Y') . '.', 'warning');
            return $this->vaiAlContribuente($soggetto);
        }
        $this->aggiungiMessaggio(count($deleghe) === 1 ? 'Delega del ' . $scadenza->format('d/m/Y') . ' generata con i versamenti ' . ($idScelti === null ? 'da versare.' : 'scelti.')
                        : count($deleghe) . ' deleghe generate (modelli diversi per ELIDE e accise).');
        return count($deleghe) === 1 ? $this->vaiAllaDelega($deleghe[0]) : $this->vaiAlContribuente($soggetto, 'deleghe');
    }

    /**
     * Inserisce nella delega i versamenti da versare con la sua data scelti
     * nella delega (tutti se il form non indica la scelta).
     */
    public function aggiungiDaVersare(Request $request, Delega $delega): Response
    {
        $this->autorizza($delega);
        $this->verificaCsrf($request);
        if (($bloccata = $this->verificaModificabile($delega)) !== null) {
            return $bloccata;
        }
        // scelti nella delega (non preselezionati: di solito restano fuori apposta, es. tolti per ravvederli)
        $idScelti = isset($request->input['scelta']) ? array_map('intval', (array) ($request->input['versamenti'] ?? [])) : null;
        if ($idScelti === []) {
            $this->aggiungiMessaggio('Scegliere i versamenti da aggiungere alla delega.', 'warning');
            return $this->vaiAllaDelega($delega);
        }
        $versamenti = array_filter((new VersamentoModel($this->dataMapper))->getDaVersare($delega->soggetto, $delega->scadenza),
                fn(Versamento $versamento) => $delega->modello->ammetteSezione($versamento->sezione) && (($idScelti === null) || in_array($versamento->id, $idScelti, true)));
        (new GenerazioneDeleghe($this->dataMapper))->aggiungi($delega, $versamenti);
        $this->aggiungiMessaggio(count($versamenti) . ' versamenti aggiunti alla delega.');
        return $this->vaiAllaDelega($delega);
    }

    /**
     * Compensa con i crediti disponibili fino a capienza.
     */
    public function compensa(Request $request, Delega $delega): Response
    {
        $this->autorizza($delega);
        $this->verificaCsrf($request);
        if (($bloccata = $this->verificaModificabile($delega)) !== null) {
            return $bloccata;
        }
        try {
            $righi = (new Compensazioni($this->dataMapper))->compensaAutomaticamente($delega);
            $this->aggiungiMessaggio(count($righi) === 0 ? 'Nessun credito da compensare.' : 'Compensati € ' . EsitoControllo::euro(array_sum(array_map(fn(Versamento $rigo) => EsitoControllo::centesimi($rigo->importoCredito), $righi))) . ' di crediti.');
        } catch (\InvalidArgumentException $errore) {
            $this->aggiungiMessaggio($errore->getMessage(), 'danger');
        }
        return $this->vaiAllaDelega($delega);
    }

    public function update(Request $request, Delega $delega): Response
    {
        $this->autorizza($delega);
        if (($bloccata = $this->verificaModificabile($delega)) !== null) {
            return $bloccata;
        }
        $dataPrecedente = $delega->scadenza->format('Y-m-d');
        $form = new DelegaForm($delega);
        if ($this->isInvioValido($request, $form)) {
            $delega = $form->resolveEntity();
            $dataCambiata = $delega->scadenza->format('Y-m-d') !== $dataPrecedente;
            $ravvedimenti = iterator_to_array((new RavvedimentoModel($this->dataMapper))->getElenco($delega), false);
            $sanzioniCivili = iterator_to_array((new SanzioneCivileModel($this->dataMapper))->getElenco($delega), false);
            $errore = $dataCambiata ? $this->verificaRicalcoli($delega, $ravvedimenti, $sanzioniCivili) : null;
            if ($errore !== null) {
                $this->aggiungiMessaggio('Data non modificata: ' . $errore, 'danger');
                return $this->vaiAllaDelega($delega);
            }
            $delega->dataModifica = new SismaDateTime();
            $primaTransazione = $this->dataMapper->startTransaction();
            $this->dataMapper->save($delega);
            foreach ((new VersamentoModel($this->dataMapper))->getElenco($delega) as $versamento) {
                if ($versamento->scadenza->format('Y-m-d') !== $delega->scadenza->format('Y-m-d')) {
                    $versamento->scadenza = $delega->scadenza;
                    $this->dataMapper->save($versamento);
                }
            }
            if ($dataCambiata) {
                // sanzioni e interessi dipendono dalla data di versamento
                foreach ($ravvedimenti as $ravvedimento) {
                    (new RavvedimentoService($this->dataMapper))->registra($ravvedimento);
                }
                foreach ($sanzioniCivili as $sanzioneCivile) {
                    (new SanzioniCiviliService($this->dataMapper))->registra($sanzioneCivile);
                }
            }
            $this->dataMapper->commitTransaction($primaTransazione);
            $ricalcolati = count($ravvedimenti) + count($sanzioniCivili);
            $this->aggiungiMessaggio('Dati della delega aggiornati' . (($dataCambiata && ($ricalcolati > 0)) ? ': ravvedimenti e sanzioni civili ricalcolati alla nuova data.' : '.'));
            return $this->vaiAllaDelega($delega);
        }
        $this->vars['pageTitle'] = 'Modifica delega';
        $this->impostaBriciole($delega, 'Modifica');
        return $this->generaVistaForm($form, $delega, false);
    }

    /**
     * Prova i calcoli alla nuova data prima di salvare: un ravvedimento o
     * una sanzione civile non ricalcolabile (es. data non successiva alla
     * scadenza originale) impedisce il cambio di data.
     *
     * @param Ravvedimento[] $ravvedimenti
     * @param SanzioneCivile[] $sanzioniCivili
     */
    private function verificaRicalcoli(Delega $delega, array $ravvedimenti, array $sanzioniCivili): ?string
    {
        try {
            foreach ($ravvedimenti as $ravvedimento) {
                (new CalcoloRavvedimento($this->dataMapper))->calcola($ravvedimento->importoTributo, $ravvedimento->scadenzaOriginale, $delega->scadenza,
                        $ravvedimento->termineDichiarazione, $ravvedimento->termineDichiarazioneSuccessiva, $ravvedimento->circostanza);
            }
            foreach ($sanzioniCivili as $sanzioneCivile) {
                (new CalcoloSanzioniCivili($this->dataMapper))->calcola($sanzioneCivile->importoContributi, $sanzioneCivile->scadenzaOriginale, $delega->scadenza,
                        $sanzioneCivile->regime, $sanzioneCivile->spontaneo);
            }
        } catch (\InvalidArgumentException | \UnexpectedValueException $errore) {
            return $errore->getMessage();
        }
        return null;
    }

    private function generaVistaForm(DelegaForm $form, Delega $delega, bool $nuova): Response
    {
        $this->impostaVariabiliForm($form, $delega);
        $this->vars['delega'] = $delega;
        $this->vars['nuova'] = $nuova;
        $this->vars['codiciIdentificativi'] = CodiceIdentificativo::cases();
        $this->vars['modelli'] = ModelloF24::cases();
        $this->vars['conti'] = $this->getContiAddebito($delega);
        return $this->render->generateView('delega/form', $this->vars, $form->getResponseType());
    }

    /**
     * Conti attivi del contribuente e, se in anagrafica, del secondo
     * soggetto (per i codici identificativi con addebito sul suo conto).
     *
     * @return array<int, string> id => etichetta
     */
    private function getContiAddebito(Delega $delega): array
    {
        $contoCorrenteModel = new ContoCorrenteModel($this->dataMapper);
        $soggetti = [$delega->soggetto];
        if ($delega->codiceFiscaleCoobbligato !== null) {
            $soggetti[] = (new ControlloDelega($this->dataMapper))->trovaSoggetto($delega, $delega->codiceFiscaleCoobbligato);
        }
        $conti = [];
        foreach (array_filter($soggetti) as $soggetto) {
            foreach ($contoCorrenteModel->getAttivi($soggetto) as $conto) {
                $conti[$conto->id] = $conto->getEtichetta() . ' (' . $soggetto->nominativo . ')';
            }
        }
        if (($delega->contoAddebito !== null) && (isset($conti[$delega->contoAddebito->id]) === false)) {
            $conti[$delega->contoAddebito->id] = $delega->contoAddebito->getEtichetta();
        }
        return $conti;
    }

    public function show(Delega $delega): Response
    {
        $this->autorizza($delega);
        $versamentoModel = new VersamentoModel($this->dataMapper);
        $this->vars['delega'] = $delega;
        $this->vars['righe'] = $versamentoModel->getPerSezione($delega);
        $this->vars['esito'] = (new ControlloDelega($this->dataMapper))->verifica($delega);
        $this->vars['sezioni'] = SezioneF24::cases();
        $this->vars['regioni'] = $this->getDenominazioniRegioni();
        $this->vars['ravvedimenti'] = (new RavvedimentoModel($this->dataMapper))->getElenco($delega);
        $this->vars['sanzioniCivili'] = (new SanzioneCivileModel($this->dataMapper))->getElenco($delega);
        $this->vars['daVersare'] = $delega->isModificabile() ? $versamentoModel->getDaVersare($delega->soggetto, $delega->scadenza) : [];
        $creditiDisponibili = [];
        if ($delega->isModificabile() && $delega->modello->ammetteCrediti()) {
            $compensazioni = new Compensazioni($this->dataMapper);
            foreach ((new CreditoModel($this->dataMapper))->getDisponibili($delega->soggetto, $delega->scadenza) as $disponibile) {
                if ($delega->modello->ammetteSezione($disponibile['credito']->sezione)) {
                    $creditiDisponibili[] = $disponibile + ['capienza' => $compensazioni->getCapienza($delega, $disponibile['credito'])];
                }
            }
        }
        $this->vars['creditiDisponibili'] = $creditiDisponibili;
        $this->vars['pageTitle'] = 'Delega F24 del ' . $delega->scadenza->format('d/m/Y');
        $this->impostaBriciole($delega);
        return $this->render->generateView('delega/show', $this->vars);
    }

    /**
     * @return array<string, string> codice => denominazione
     */
    private function getDenominazioniRegioni(): array
    {
        $regioni = [];
        foreach ((new CodiceTabellaF24Model($this->dataMapper))->getVoci(TabellaF24::regioni) as $regione) {
            $regioni[$regione->codice] = $regione->descrizione;
        }
        return $regioni;
    }

    /**
     * Passaggio di stato della delega (CambioStatoDelega).
     */
    public function stato(Request $request, Delega $delega, StatoDelega $stato): Response
    {
        $this->autorizza($delega);
        $this->verificaCsrf($request);
        $azione = $stato->getAzione($delega->stato);
        $errore = (new CambioStatoDelega($this->dataMapper))->applica($delega, $stato, self::leggiDatiStato($request));
        if ($errore !== null) {
            $this->aggiungiMessaggio($errore, 'danger');
        } else {
            $this->aggiungiMessaggio($azione . ': la delega è ora ' . mb_strtolower($stato->getLabel()) . '.');
        }
        return $this->vaiAllaDelega($delega);
    }

    /**
     * Dati della consegna e della quietanza dal form del passaggio di stato.
     */
    private static function leggiDatiStato(Request $request): array
    {
        return [
            'dataConsegna' => self::leggiData((string) ($request->input['dataConsegna'] ?? '')),
            'canaleConsegna' => CanaleConsegna::tryFrom((string) ($request->input['canaleConsegna'] ?? '')),
            'dataQuietanza' => self::leggiData((string) ($request->input['dataQuietanza'] ?? '')),
            'canalePagamento' => CanalePagamento::tryFrom((string) ($request->input['canalePagamento'] ?? '')),
            'protocollo' => (string) ($request->input['protocollo'] ?? ''),
        ];
    }

    /**
     * Deleghe dello studio filtrate per stato e periodo di scadenza (di
     * default le confermate), da selezionare per scaricarle in un archivio
     * ZIP, un PDF per delega, o per farle avanzare di stato insieme.
     */
    public function elenco(string $stato = StatoDelega::confermata->value, string $dal = '', string $al = ''): Response
    {
        $filtri = ['stato' => StatoDelega::tryFrom($stato), 'dal' => self::leggiData($dal), 'al' => self::leggiData($al)];
        $delegaModel = new DelegaModel($this->dataMapper);
        $versamentoModel = new VersamentoModel($this->dataMapper);
        $voci = [];
        foreach ($delegaModel->cerca($this->studio, null, $filtri['stato'], $filtri['dal'], $filtri['al'], 0, self::MASSIMO_ELENCO) as $delega) {
            $voci[] = ['delega' => $delega, 'totali' => $versamentoModel->getTotali($delega)];
        }
        $this->vars['voci'] = $voci;
        $this->vars['totaleRisultati'] = $delegaModel->contaRisultati($this->studio, null, $filtri['stato'], $filtri['dal'], $filtri['al']);
        $this->vars['massimoElenco'] = self::MASSIMO_ELENCO;
        $this->vars['filtri'] = $filtri;
        $this->vars['stati'] = StatoDelega::cases();
        $this->vars['passaggiMassivi'] = [StatoDelega::confermata, StatoDelega::trasmessa, StatoDelega::consegnata, StatoDelega::quietanzata];
        $this->vars['canaliConsegna'] = CanaleConsegna::cases();
        $this->vars['canaliPagamento'] = CanalePagamento::cases();
        $invioPosta = $this->getInvioPosta();
        $this->vars['caselleConfigurate'] = array_values(array_filter(TipoCasellaPosta::cases(), fn(TipoCasellaPosta $tipo) => $invioPosta->getCasella($this->studio, $tipo) !== null));
        $this->vars['regolaPecOEmail'] = self::REGOLA_PEC_O_EMAIL;
        $this->vars['modelloOggetto'] = MessaggioDelega::MODELLO_OGGETTO;
        $this->vars['modelloTesto'] = MessaggioDelega::MODELLO_TESTO;
        $this->vars['segnaposto'] = MessaggioDelega::getSegnaposto();
        $this->vars['massimoInvio'] = self::MASSIMO_INVIO;
        $this->vars['massimoStampa'] = self::MASSIMO_STAMPA;
        $this->vars['pageTitle'] = 'Deleghe dello studio';
        $this->vars['briciole'] = ['Deleghe F24' => '/contribuente/index', 'Deleghe dello studio' => null];
        return $this->render->generateView('delega/elenco', $this->vars);
    }

    /**
     * Archivio ZIP con il PDF di ogni delega selezionata nell'elenco
     * (PdfF24, stesso nome del PDF singolo, con un numero se due deleghe
     * hanno lo stesso nome). Prima dei PDF, con "conferma" le bozze senza
     * errori diventano confermate e con "consegna" le confermate diventano
     * consegnate al cliente con la data di oggi e il canale scelto; le bozze
     * rimaste hanno la filigrana.
     */
    public function zip(Request $request): Response
    {
        $this->verificaCsrf($request);
        $deleghe = $this->getDelegheSelezionate($request);
        if (count($deleghe) === 0) {
            $this->aggiungiMessaggio('Seleziona almeno una delega.', 'danger');
            return $this->tornaAllElenco($request);
        }
        $canale = isset($request->input['consegna']) ? CanaleConsegna::tryFrom((string) ($request->input['canaleConsegnaZip'] ?? '')) : null;
        if (isset($request->input['consegna']) && ($canale === null)) {
            $this->aggiungiMessaggio('Indicare il canale della consegna al cliente.', 'danger');
            return $this->tornaAllElenco($request);
        }
        $esiti = $this->aggiornaPerStampa($deleghe, isset($request->input['conferma']), $canale);
        $copie = isset($request->input['copie']);
        $file = [];
        foreach ($deleghe as $delega) {
            $nome = PdfF24::getNomeFile($delega, $delega->soggetto);
            for ($numero = 2; isset($file[$nome]); $numero++) {
                $nome = preg_replace('/(_\d+)?\.pdf$/', '_' . $numero . '.pdf', $nome);
            }
            $file[$nome] = $this->generaPdf($delega, $copie && ($delega->modello !== ModelloF24::semplificato));
        }
        $this->vars['contenuto'] = self::creaZip($file);
        $this->vars['nomeFile'] = 'Deleghe_F24_' . date('Ymd_His') . '.zip';
        $this->vars['tipoContenuto'] = 'application/zip';
        $this->vars['segnaleDownload'] = (string) ($request->input['segnaleDownload'] ?? '');
        $this->aggiungiRiepilogoStampa('Scaricate', $deleghe, isset($request->input['conferma']), $canale, $esiti);
        return $this->render->generateView('delega/pdf', $this->vars);
    }

    /**
     * Pagina di stampa con i modelli F24 di tutte le deleghe selezionate
     * nell'elenco, una dopo l'altra (al massimo MASSIMO_STAMPA: oltre,
     * l'anteprima di stampa del browser diventa troppo lenta), con
     * le opzioni dello ZIP: copie, conferma delle bozze e consegna al
     * cliente. Si apre in un'altra scheda: gli errori sono nella pagina.
     */
    public function stampaMassiva(Request $request): Response
    {
        $this->verificaCsrf($request);
        $this->vars['segnaleDownload'] = (string) ($request->input['segnaleDownload'] ?? '');
        $this->vars['fogli'] = [];
        $this->vars['riepilogo'] = null;
        $selezionate = count(array_unique(array_map('intval', (array) ($request->input['deleghe'] ?? []))));
        $canale = isset($request->input['consegna']) ? CanaleConsegna::tryFrom((string) ($request->input['canaleConsegnaZip'] ?? '')) : null;
        $this->vars['errore'] = match (true) {
            $selezionate === 0 => 'Seleziona almeno una delega.',
            $selezionate > self::MASSIMO_STAMPA => sprintf('Selezionate %d deleghe: se ne stampano al massimo %d per volta. Restringi la selezione o scarica lo ZIP.', $selezionate, self::MASSIMO_STAMPA),
            isset($request->input['consegna']) && ($canale === null) => 'Indicare il canale della consegna al cliente.',
            default => null,
        };
        if ($this->vars['errore'] === null) {
            $deleghe = $this->getDelegheSelezionate($request);
            $esiti = $this->aggiornaPerStampa($deleghe, isset($request->input['conferma']), $canale);
            $copie = isset($request->input['copie']);
            $controllo = new ControlloDelega($this->dataMapper);
            foreach ($deleghe as $delega) {
                $esito = $controllo->verifica($delega);
                [$pagine, $numeroModelli] = $this->getPagine($delega, $esito, $copie && ($delega->modello !== ModelloF24::semplificato));
                $this->vars['fogli'][] = ['delega' => $delega, 'esito' => $esito, 'pagine' => $pagine, 'numeroModelli' => $numeroModelli];
            }
            $this->vars['riepilogo'] = $this->aggiungiRiepilogoStampa('Stampate', $deleghe, isset($request->input['conferma']), $canale, $esiti);
        }
        return $this->render->generateView('delega/stampaMassiva', $this->vars);
    }

    /**
     * Messaggio con i passaggi di stato fatti con la stampa o il download
     * di più deleghe, mostrato nell'elenco ricaricato.
     *
     * @param Delega[] $deleghe
     * @param array{confermate: int, consegnate: int} $esiti
     */
    private function aggiungiRiepilogoStampa(string $azione, array $deleghe, bool $conferma, ?CanaleConsegna $canale, array $esiti): ?string
    {
        if (($conferma === false) && ($canale === null)) {
            return null;
        }
        $bozze = count(array_filter($deleghe, fn(Delega $delega) => $delega->stato === StatoDelega::bozza));
        $parti = array_filter([
            $conferma ? $esiti['confermate'] . ' bozze confermate' : null,
            $bozze > 0 ? $bozze . ' bozze con la filigrana' . ($conferma ? ' (errori da correggere)' : '') : null,
            $canale !== null ? $esiti['consegnate'] . ' consegnate al cliente (' . $canale->getLabel() . ')' : null,
        ]);
        $riepilogo = sprintf('%s %d deleghe: %s.', $azione, count($deleghe), implode(', ', $parti));
        $this->aggiungiMessaggio($riepilogo, $bozze > 0 ? 'warning' : 'success');
        return $riepilogo;
    }

    /**
     * Fa avanzare di stato le deleghe selezionate nell'elenco: conferma,
     * trasmissione, consegna al cliente (data e canale) o quietanza (data,
     * di default la scadenza di ogni delega, e per le deleghe consegnate il
     * canale del pagamento). Si applica solo alle deleghe per cui è il passo
     * successivo; le altre restano come sono e sono indicate nel messaggio.
     * I passaggi all'indietro si fanno dalla scheda della delega.
     */
    public function statoMassivo(Request $request): Response
    {
        $this->verificaCsrf($request);
        $stato = StatoDelega::tryFrom((string) ($request->input['nuovoStato'] ?? ''));
        $deleghe = $this->getDelegheSelezionate($request);
        if (($stato === null) || ($stato === StatoDelega::bozza) || (count($deleghe) === 0)) {
            $this->aggiungiMessaggio('Seleziona almeno una delega e il nuovo stato.', 'danger');
            return $this->tornaAllElenco($request);
        }
        $dati = self::leggiDatiStato($request);
        $cambioStato = new CambioStatoDelega($this->dataMapper);
        $aggiornate = 0;
        $escluse = [];
        $primaTransazione = $this->dataMapper->startTransaction();
        foreach ($deleghe as $delega) {
            $etichetta = $delega->soggetto->nominativo . ' ' . $delega->scadenza->format('d/m/Y');
            if (($stato->isAvanti($delega->stato) === false) || (in_array($stato, $delega->getPassaggi(), true) === false)) {
                $escluse[] = $etichetta . ' (' . mb_strtolower($delega->stato->getLabel()) . ')';
                continue;
            }
            $errore = $cambioStato->applica($delega, $stato, ['dataQuietanza' => $dati['dataQuietanza'] ?? $delega->scadenza] + $dati);
            if ($errore === null) {
                $aggiornate++;
            } else {
                $escluse[] = $etichetta . ': ' . mb_strtolower(rtrim($errore, '.'), 'UTF-8');
            }
        }
        $this->dataMapper->commitTransaction($primaTransazione);
        $azione = $stato->getAzione($stato === StatoDelega::confermata ? StatoDelega::bozza : StatoDelega::confermata);
        $this->aggiungiMessaggio(sprintf('%s: %d deleghe aggiornate.', $azione, $aggiornate), $aggiornate > 0 ? 'success' : 'warning');
        if (count($escluse) > 0) {
            $this->aggiungiMessaggio('Non aggiornate: ' . implode('; ', $escluse) . '.', 'warning');
        }
        return $this->tornaAllElenco($request);
    }

    /**
     * @return Delega[] deleghe dello studio selezionate nell'elenco
     */
    private function getDelegheSelezionate(Request $request): array
    {
        $delegaModel = new DelegaModel($this->dataMapper);
        $deleghe = [];
        foreach (array_unique(array_map('intval', (array) ($request->input['deleghe'] ?? []))) as $id) {
            $delega = $delegaModel->getEntityById($id);
            if ($delega !== null) {
                $this->autorizza($delega);
                $deleghe[] = $delega;
            }
        }
        return $deleghe;
    }

    /**
     * Torna all'elenco con i filtri del form.
     */
    private function tornaAllElenco(Request $request): Response
    {
        $url = 'delega/elenco/stato/' . (StatoDelega::tryFrom((string) ($request->input['filtroStato'] ?? ''))?->value ?? 'tutti');
        foreach (['dal' => 'filtroDal', 'al' => 'filtroAl'] as $parametro => $campo) {
            $data = self::leggiData((string) ($request->input[$campo] ?? ''));
            if ($data !== null) {
                $url .= '/' . $parametro . '/' . $data->format('Y-m-d');
            }
        }
        return $this->router->redirect($url);
    }

    /**
     * Passaggi di stato richiesti con la stampa o il download: conferma
     * delle bozze senza errori, poi consegna al cliente con la data di oggi
     * delle deleghe confermate (anche quelle appena confermate).
     *
     * @param Delega[] $deleghe
     * @return array{confermate: int, consegnate: int}
     */
    private function aggiornaPerStampa(array $deleghe, bool $conferma, ?CanaleConsegna $canale): array
    {
        $esiti = ['confermate' => 0, 'consegnate' => 0];
        if (($conferma === false) && ($canale === null)) {
            return $esiti;
        }
        $cambioStato = new CambioStatoDelega($this->dataMapper);
        $primaTransazione = $this->dataMapper->startTransaction();
        foreach ($deleghe as $delega) {
            if ($conferma && ($delega->stato === StatoDelega::bozza) && ($cambioStato->applica($delega, StatoDelega::confermata) === null)) {
                $esiti['confermate']++;
            }
            if (($canale !== null) && $cambioStato->consegna($delega, $canale)) {
                $esiti['consegnate']++;
            }
        }
        $this->dataMapper->commitTransaction($primaTransazione);
        return $esiti;
    }

    /**
     * @param array<string, string> $file nome => contenuto
     */
    private static function creaZip(array $file): string
    {
        $percorso = tempnam(sys_get_temp_dir(), 'deleghe-zip-');
        $archivio = new \ZipArchive();
        if ($archivio->open($percorso, \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Archivio ZIP non creato.');
        }
        foreach ($file as $nome => $contenuto) {
            $archivio->addFromString($nome, $contenuto);
        }
        $archivio->close();
        $contenuto = file_get_contents($percorso);
        unlink($percorso);
        return $contenuto;
    }

    /**
     * Riporta in una nuova data i versamenti inseriti a mano nella delega
     * (non le compensazioni né i versamenti generati dagli altri moduli),
     * con i riferimenti aggiornati (CopiaVersamenti): vanno tra i versamenti
     * da versare e, a richiesta, nella delega di quella data.
     */
    public function duplica(Request $request, Delega $delega, string $scadenza = ''): Response
    {
        $this->autorizza($delega);
        $data = self::leggiData((string) ($request->input['scadenza'] ?? $scadenza)) ?? CopiaVersamenti::spostaData($delega->scadenza, 1);
        $copiaVersamenti = new CopiaVersamenti($this->dataMapper);
        $copie = $copiaVersamenti->copiaDelega($delega, $data);
        $errori = $copiaVersamenti->verifica($copie);
        if (($request->server['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->verificaCsrf($request);
            if ((count($copie) > 0) && (count($errori) === 0)) {
                $primaTransazione = $this->dataMapper->startTransaction();
                $copiaVersamenti->salva($copie);
                $deleghe = isset($request->input['genera']) ? (new GenerazioneDeleghe($this->dataMapper))->genera($delega->soggetto, $data, isset($request->input['compensa'])) : [];
                $this->dataMapper->commitTransaction($primaTransazione);
                $this->aggiungiMessaggio(count($copie) . ' versamenti riportati al ' . $data->format('d/m/Y') . (count($deleghe) > 0 ? ' e delega generata.' : ': sono tra quelli da versare.'));
                return count($deleghe) === 1 ? $this->vaiAllaDelega($deleghe[0]) : $this->vaiAlContribuente($delega->soggetto);
            }
            $this->aggiungiMessaggio('Nessun versamento da riportare o copie non valide.', 'danger');
        }
        $this->vars['delega'] = $delega;
        $this->vars['dataCopia'] = $data;
        $this->vars['copie'] = $copie;
        $this->vars['erroriCopie'] = $errori;
        $this->vars['pageTitle'] = 'Duplica delega';
        $this->impostaBriciole($delega, 'Duplica');
        return $this->render->generateView('delega/duplica', $this->vars);
    }

    /**
     * Elimina la delega in bozza: i versamenti tornano da versare, tranne gli
     * utilizzi dei crediti e i versamenti calcolati nella delega
     * (ravvedimenti e sanzioni civili, eliminati con il calcolo).
     */
    public function delete(Request $request, Delega $delega): Response
    {
        $this->autorizza($delega);
        $this->verificaCsrf($request);
        if (($bloccata = $this->verificaModificabile($delega)) !== null) {
            return $bloccata;
        }
        $soggetto = $delega->soggetto;
        $tornati = 0;
        $primaTransazione = $this->dataMapper->startTransaction();
        // i calcoli puntano alla delega (il framework ne impedisce l'eliminazione finché esistono):
        // si eliminano con i loro servizi, che tolgono i righi generati e riportano gli interessi delle rate rateizzate
        foreach ((new RavvedimentoModel($this->dataMapper))->getElenco($delega) as $ravvedimento) {
            (new RavvedimentoService($this->dataMapper))->elimina($ravvedimento);
        }
        foreach ((new SanzioneCivileModel($this->dataMapper))->getElenco($delega) as $sanzioneCivile) {
            (new SanzioniCiviliService($this->dataMapper))->elimina($sanzioneCivile);
        }
        foreach ((new VersamentoModel($this->dataMapper))->getElenco($delega) as $versamento) {
            if (($versamento->credito !== null) || in_array($versamento->origine, self::ORIGINI_DELEGA, true)) {
                $this->dataMapper->delete($versamento);
            } else {
                $versamento->delega = null;
                $this->dataMapper->save($versamento);
                $tornati++;
            }
        }
        $this->dataMapper->delete($delega);
        $this->dataMapper->commitTransaction($primaTransazione);
        $this->aggiungiMessaggio('Delega eliminata' . ($tornati > 0 ? ': ' . $tornati . ' versamenti sono tornati tra quelli da versare.' : '.'));
        return $this->vaiAlContribuente($soggetto);
    }

    /**
     * Modelli F24 ufficiali compilati, uno per modello della ripartizione:
     * la copia per il soggetto che effettua il versamento o, con $copie,
     * anche le due copie per la banca.
     */
    public function stampa(Request $request, Delega $delega, bool $copie = false): Response
    {
        $this->autorizza($delega);
        $this->aggiornaInStampa($request, $delega);
        $esito = (new ControlloDelega($this->dataMapper))->verifica($delega);
        [$pagine, $numeroModelli] = $this->getPagine($delega, $esito, $copie);
        $this->vars['pagine'] = $pagine;
        $this->vars['delega'] = $delega;
        $this->vars['soggetto'] = $delega->soggetto;
        $this->vars['esito'] = $esito;
        $this->vars['copie'] = $copie;
        $this->vars['numeroModelli'] = $numeroModelli;
        return $this->render->generateView('delega/stampa', $this->vars);
    }

    /**
     * Le stesse pagine della stampa in PDF, da scaricare.
     */
    public function pdf(Request $request, Delega $delega, bool $copie = false): Response
    {
        $this->autorizza($delega);
        $this->aggiornaInStampa($request, $delega);
        $this->vars['contenuto'] = $this->generaPdf($delega, $copie);
        $this->vars['nomeFile'] = PdfF24::getNomeFile($delega, $delega->soggetto);
        return $this->render->generateView('delega/pdf', $this->vars);
    }

    /**
     * Stampa e PDF dal form della scheda (POST): con "conferma" la bozza
     * senza errori diventa confermata (con errori resta in bozza e ha la
     * filigrana), con "consegna" la delega confermata diventa consegnata al
     * cliente con la data di oggi e il canale scelto.
     */
    private function aggiornaInStampa(Request $request, Delega $delega): void
    {
        $conferma = isset($request->input['conferma']);
        $canale = isset($request->input['consegna']) ? CanaleConsegna::tryFrom((string) ($request->input['canaleConsegna'] ?? '')) : null;
        if ((($request->server['REQUEST_METHOD'] ?? 'GET') !== 'POST') || (($conferma === false) && ($canale === null))) {
            return;
        }
        $this->verificaCsrf($request);
        $this->vars['segnaleDownload'] = (string) ($request->input['segnaleDownload'] ?? '');
        $bozza = $delega->stato === StatoDelega::bozza;
        $esiti = $this->aggiornaPerStampa([$delega], $conferma, $canale);
        if ($delega->stato === StatoDelega::bozza) {
            $this->aggiungiMessaggio($conferma ? 'La delega contiene errori: resta in bozza e la stampa ha la filigrana.' : 'La bozza non si consegna senza conferma: la stampa ha la filigrana.', 'warning');
        } elseif ($esiti['consegnate'] > 0) {
            $this->aggiungiMessaggio(sprintf('La delega è ora %sconsegnata al cliente (%s).', $bozza ? 'confermata e ' : '', $canale->getLabel()));
        } elseif ($esiti['confermate'] > 0) {
            $this->aggiungiMessaggio('Conferma: la delega è ora confermata.');
        }
    }

    /**
     * Invio della delega al cliente in PDF dalla casella dello studio scelta,
     * e-mail ordinaria o PEC (InvioPosta). Riuscito l'invio, la delega
     * confermata diventa consegnata con la data di oggi, il canale e
     * l'indirizzo; quella già consegnata registra l'ultimo invio.
     */
    public function invia(Request $request, Delega $delega): Response
    {
        $this->autorizza($delega);
        if ($delega->isInviabile() === false) {
            $this->aggiungiMessaggio('Si invia al cliente solo la delega confermata o già consegnata.', 'danger');
            return $this->vaiAllaDelega($delega);
        }
        $soggetto = $delega->soggetto;
        $invioPosta = $this->getInvioPosta();
        $caselle = array_values(array_filter(TipoCasellaPosta::cases(), fn(TipoCasellaPosta $tipo) => $invioPosta->getCasella($this->studio, $tipo) !== null));
        $indirizzi = self::getIndirizzi($soggetto, $this->dataMapper);
        $esito = (new ControlloDelega($this->dataMapper))->verifica($delega);
        $tipo = TipoCasellaPosta::tryFrom((string) ($request->input['tipoCasella'] ?? '')) ?? self::getCasellaProposta($caselle, $indirizzi);
        $dati = [
            'tipoCasella' => $tipo,
            'destinatario' => trim((string) ($request->input['destinatario'] ?? ($tipo === null ? '' : ($indirizzi[$tipo->value][0] ?? '')))),
            'oggetto' => trim((string) ($request->input['oggetto'] ?? self::getOggetto($delega, $soggetto))),
            'testo' => str_replace("\r\n", "\n", (string) ($request->input['testo'] ?? self::getTesto($delega, $soggetto, $this->studio->denominazione, $esito->getSaldo()))),
            'copie' => ($request->server['REQUEST_METHOD'] ?? 'GET') === 'POST' ? isset($request->input['copie']) : true,
        ];
        $errori = [];
        if (($request->server['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->verificaCsrf($request);
            if (($tipo === null) || (in_array($tipo, $caselle, true) === false)) {
                $errori['tipoCasella'] = 'Scegliere una casella configurata dello studio.';
            }
            if (filter_var($dati['destinatario'], FILTER_VALIDATE_EMAIL) === false) {
                $errori['destinatario'] = 'Indirizzo del destinatario non valido.';
            }
            if (($dati['oggetto'] === '') || (mb_strlen($dati['oggetto']) > 255)) {
                $errori['oggetto'] = 'Indicare l\'oggetto (al massimo 255 caratteri).';
            }
            if (trim($dati['testo']) === '') {
                $errori['testo'] = 'Indicare il testo del messaggio.';
            }
            if (count($errori) === 0) {
                $messaggio = new Messaggio($dati['destinatario'], $dati['oggetto'], $dati['testo']);
                $messaggio->allega(PdfF24::getNomeFile($delega, $soggetto), $this->generaPdf($delega, $dati['copie']), 'application/pdf');
                try {
                    $invioPosta->invia($this->studio, $tipo, $messaggio);
                    $consegna = $this->registraInvio($delega, $tipo, $dati['destinatario']);
                    $this->aggiungiMessaggio(sprintf('Delega inviata via %s a %s%s.', $tipo->getLabel(), $dati['destinatario'], $consegna ? ': la delega è ora consegnata' : ''));
                    return $this->vaiAllaDelega($delega);
                } catch (InvioPostaException $errore) {
                    $errori['invio'] = $errore->getMessage();
                }
            }
        }
        $this->vars['delega'] = $delega;
        $this->vars['esito'] = $esito;
        $this->vars['caselle'] = $caselle;
        $this->vars['indirizzi'] = $indirizzi;
        $this->vars['dati'] = $dati;
        $this->vars['erroriInvio'] = $errori;
        $this->vars['nomeFile'] = PdfF24::getNomeFile($delega, $soggetto);
        $this->vars['pageTitle'] = 'Invia la delega al cliente';
        $this->impostaBriciole($delega, 'Invio al cliente');
        return $this->render->generateView('delega/invia', $this->vars, count($errori) > 0 ? ResponseType::httpBadRequest : ResponseType::httpOk);
    }

    protected function getInvioPosta(): InvioPosta
    {
        return new InvioPosta($this->dataMapper);
    }

    /**
     * Invio ai clienti delle deleghe selezionate nell'elenco, ognuna con il
     * suo PDF e l'oggetto e il testo dei modelli comuni compilati per la
     * delega (MessaggioDelega). La casella segue la regola scelta (PEC se il
     * cliente ce l'ha, altrimenti e-mail; solo PEC; solo e-mail), con
     * l'indirizzo principale del cliente di quel tipo. Con "conferma" le
     * bozze senza errori sono confermate prima; si inviano solo le deleghe
     * confermate, che diventano consegnate.
     *
     * Le deleghe si inviano una per volta, al massimo MASSIMO_INVIO e per
     * TEMPO_MASSIMO_INVIO secondi, sotto i tempi di risposta del server web:
     * il riepilogo dice quante ne restano da inviare.
     */
    public function invioMassivo(Request $request): Response
    {
        $this->verificaCsrf($request);
        $deleghe = $this->getDelegheSelezionate($request);
        $regola = (string) ($request->input['regolaCasella'] ?? '');
        $invioPosta = $this->getInvioPosta();
        $caselle = array_values(array_filter(TipoCasellaPosta::cases(), fn(TipoCasellaPosta $tipo) => $invioPosta->getCasella($this->studio, $tipo) !== null));
        $tipi = match ($regola) {
            self::REGOLA_PEC_O_EMAIL => array_values(array_filter([TipoCasellaPosta::pec, TipoCasellaPosta::email], fn(TipoCasellaPosta $tipo) => in_array($tipo, $caselle, true))),
            TipoCasellaPosta::pec->value => in_array(TipoCasellaPosta::pec, $caselle, true) ? [TipoCasellaPosta::pec] : [],
            TipoCasellaPosta::email->value => in_array(TipoCasellaPosta::email, $caselle, true) ? [TipoCasellaPosta::email] : [],
            default => [],
        };
        $oggetto = trim((string) ($request->input['oggettoInvio'] ?? ''));
        $testo = str_replace("\r\n", "\n", (string) ($request->input['testoInvio'] ?? ''));
        $errori = [];
        if (count($deleghe) === 0) {
            $errori[] = 'Seleziona almeno una delega.';
        }
        if (count($tipi) === 0) {
            $errori[] = 'Scegli quale casella usare tra quelle configurate dello studio (Studio > Posta in uscita).';
        }
        if (($oggetto === '') || (trim($testo) === '')) {
            $errori[] = 'Indicare l\'oggetto e il testo del messaggio.';
        }
        $sconosciuti = MessaggioDelega::getSegnapostoSconosciuti($oggetto . ' ' . $testo);
        if (count($sconosciuti) > 0) {
            $errori[] = 'Segnaposto sconosciuti: {' . implode('}, {', $sconosciuti) . '}.';
        }
        if (count($errori) > 0) {
            $this->aggiungiMessaggio(implode(' ', $errori), 'danger');
            return $this->tornaAllElenco($request);
        }
        $conferma = isset($request->input['confermaInvio']);
        $copie = isset($request->input['copieInvio']);
        $cambioStato = new CambioStatoDelega($this->dataMapper);
        $controllo = new ControlloDelega($this->dataMapper);
        $riepilogo = ['inviate' => [], 'senzaRecapito' => [], 'escluse' => [], 'nonRiuscite' => []];
        $inizio = microtime(true);
        $restanti = 0;
        foreach ($deleghe as $delega) {
            $etichetta = $delega->soggetto->nominativo . ' ' . $delega->scadenza->format('d/m/Y');
            if ((count($riepilogo['inviate']) + count($riepilogo['nonRiuscite']) >= self::MASSIMO_INVIO) || ((microtime(true) - $inizio) > self::TEMPO_MASSIMO_INVIO)) {
                $restanti++;
                continue;
            }
            if ($conferma && ($delega->stato === StatoDelega::bozza) && ($cambioStato->applica($delega, StatoDelega::confermata) !== null)) {
                $riepilogo['escluse'][] = $etichetta . ' (bozza con errori)';
                continue;
            }
            if ($delega->stato !== StatoDelega::confermata) {
                $riepilogo['escluse'][] = $etichetta . ' (' . mb_strtolower($delega->stato->getLabel()) . ')';
                continue;
            }
            $indirizzi = self::getIndirizzi($delega->soggetto, $this->dataMapper);
            $tipo = null;
            foreach ($tipi as $candidato) {
                if (count($indirizzi[$candidato->value]) > 0) {
                    $tipo = $candidato;
                    break;
                }
            }
            if ($tipo === null) {
                $riepilogo['senzaRecapito'][] = $etichetta;
                continue;
            }
            $destinatario = $indirizzi[$tipo->value][0];
            $saldo = $controllo->verifica($delega)->getSaldo();
            $messaggio = new Messaggio($destinatario, mb_substr(MessaggioDelega::compila($oggetto, $delega, $delega->soggetto, $this->studio->denominazione, $saldo), 0, 255), MessaggioDelega::compila($testo, $delega, $delega->soggetto, $this->studio->denominazione, $saldo));
            $messaggio->allega(PdfF24::getNomeFile($delega, $delega->soggetto), $this->generaPdf($delega, $copie && ($delega->modello !== ModelloF24::semplificato)), 'application/pdf');
            try {
                $invioPosta->invia($this->studio, $tipo, $messaggio);
                $this->registraInvio($delega, $tipo, $destinatario);
                $riepilogo['inviate'][] = $etichetta;
            } catch (InvioPostaException $errore) {
                $riepilogo['nonRiuscite'][] = $etichetta . ': ' . $errore->getMessage();
            }
        }
        $this->aggiungiMessaggio(sprintf('Inviate %d deleghe ai clienti: ora sono consegnate.', count($riepilogo['inviate'])), count($riepilogo['inviate']) > 0 ? 'success' : 'warning');
        foreach (['senzaRecapito' => ['Senza recapito del tipo scelto in anagrafica', 'warning'], 'escluse' => ['Non inviate perché non confermate', 'warning'], 'nonRiuscite' => ['Invio non riuscito (restano confermate)', 'danger']] as $chiave => [$titolo, $tipoMessaggio]) {
            if (count($riepilogo[$chiave]) > 0) {
                $this->aggiungiMessaggio($titolo . ': ' . implode('; ', $riepilogo[$chiave]) . '.', $tipoMessaggio);
            }
        }
        if ($restanti > 0) {
            $this->aggiungiMessaggio(sprintf('Restano %d deleghe selezionate da inviare: selezionale e invia di nuovo.', $restanti), 'info');
        }
        return $this->tornaAllElenco($request);
    }

    /**
     * Indirizzi e-mail e PEC del soggetto in anagrafica, il principale per
     * primo.
     *
     * @return array<string, string[]> per valore di TipoCasellaPosta
     */
    private static function getIndirizzi(Soggetto $soggetto, DataMapper $dataMapper): array
    {
        $indirizzi = [TipoCasellaPosta::email->value => [], TipoCasellaPosta::pec->value => []];
        foreach ((new RecapitoModel($dataMapper))->getElenco($soggetto) as $recapito) {
            $chiave = match ($recapito->tipoRecapito) {
                TipoRecapito::email => TipoCasellaPosta::email->value,
                TipoRecapito::pec => TipoCasellaPosta::pec->value,
                default => null,
            };
            if (($chiave !== null) && (in_array($recapito->valore, $indirizzi[$chiave], true) === false)) {
                $recapito->principale ? array_unshift($indirizzi[$chiave], $recapito->valore) : $indirizzi[$chiave][] = $recapito->valore;
            }
        }
        return $indirizzi;
    }

    /**
     * Casella proposta: l'e-mail se il cliente ha un indirizzo e-mail o se
     * la PEC non è disponibile, altrimenti la PEC.
     *
     * @param TipoCasellaPosta[] $caselle configurate
     * @param array<string, string[]> $indirizzi
     */
    private static function getCasellaProposta(array $caselle, array $indirizzi): ?TipoCasellaPosta
    {
        foreach ($caselle as $tipo) {
            if (count($indirizzi[$tipo->value]) > 0) {
                return $tipo;
            }
        }
        return $caselle[0] ?? null;
    }

    private static function getOggetto(Delega $delega, Soggetto $soggetto): string
    {
        return MessaggioDelega::compila(MessaggioDelega::MODELLO_OGGETTO, $delega, $soggetto, '', 0);
    }

    private static function getTesto(Delega $delega, Soggetto $soggetto, string $studio, int $saldo): string
    {
        return MessaggioDelega::compila(MessaggioDelega::MODELLO_TESTO, $delega, $soggetto, $studio, $saldo);
    }

    /**
     * Invio riuscito: la delega diventa (o resta) consegnata con la data di
     * oggi, il canale della casella e l'indirizzo.
     *
     * @return bool true se la delega era confermata
     */
    private function registraInvio(Delega $delega, TipoCasellaPosta $tipo, string $destinatario): bool
    {
        $consegna = $delega->stato === StatoDelega::confermata;
        $delega->stato = StatoDelega::consegnata;
        $delega->dataConsegna = new SismaDate();
        $delega->canaleConsegna = CanaleConsegna::daCasella($tipo);
        $delega->destinatarioConsegna = $destinatario;
        $delega->dataModifica = new SismaDateTime();
        $this->dataMapper->save($delega);
        return $consegna;
    }

    private function generaPdf(Delega $delega, bool $copie): string
    {
        [$pagine] = $this->getPagine($delega, (new ControlloDelega($this->dataMapper))->verifica($delega), $copie);
        return (new PdfF24())->genera($pagine, sprintf('F24 %s - %s', $delega->scadenza->format('d/m/Y'), $delega->soggetto->nominativo), $delega->stato === StatoDelega::bozza ? PdfF24::FILIGRANA_BOZZA : null);
    }

    /**
     * Pagine dei modelli F24 ufficiali compilati, uno per modello della
     * ripartizione; la delega non ripartibile (es. saldo negativo) si
     * mostra in anteprima su un solo modello.
     *
     * @return array{0: array, 1: int} pagine e numero di modelli
     */
    private function getPagine(Delega $delega, EsitoControllo $esito, bool $copie): array
    {
        $soggetto = $delega->soggetto;
        $modelli = $esito->modelli;
        if (count($modelli) === 0) {
            $anteprima = new ModelloCompilato();
            foreach ((new VersamentoModel($this->dataMapper))->getPerSezione($delega) as $righeSezione) {
                foreach ($righeSezione as $riga) {
                    $anteprima->aggiungi($riga, EsitoControllo::centesimi($riga->importoDebito), EsitoControllo::centesimi($riga->importoCredito));
                }
            }
            $modelli = [$anteprima];
        }
        $modulo = new ModuloUfficialeF24($delega, $soggetto, (new DatiContribuente($this->dataMapper))->getDomicilio($soggetto, $delega->scadenza));
        return [array_merge(...array_map(fn(ModelloCompilato $modello) => $modulo->getPagine($modello, $copie), $modelli)), count($modelli)];
    }
}

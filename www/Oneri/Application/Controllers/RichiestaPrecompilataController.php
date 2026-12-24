<?php

namespace Oneri\Application\Controllers;

use Anagrafica\Application\Entities\Soggetto;
use Anagrafica\Application\Enumerations\TipoSoggetto;
use Anagrafica\Application\Models\SoggettoModel;
use Deleghe\Application\Models\IntermediarioModel;
use Oneri\Application\BaseClasses\OneriController;
use Oneri\Application\Entities\ContribuenteRichiesta;
use Oneri\Application\Entities\RichiestaPrecompilata;
use Oneri\Application\Enumerations\ModelloPrecompilata;
use Oneri\Application\Enumerations\StatoRichiesta;
use Oneri\Application\Enumerations\TipoRichiedente;
use Oneri\Application\Forms\ContribuenteRichiestaForm;
use Oneri\Application\Forms\RichiestaPrecompilataForm;
use Oneri\Application\Models\ContribuenteRichiestaModel;
use Oneri\Application\Models\DelegaPrecompilataModel;
use Oneri\Application\Models\RichiestaPrecompilataModel;
use Oneri\Application\Services\DichiarazioniPrecedenti;
use Oneri\Application\Services\Telematico\GeneratoreRichiestaPrecompilata;
use Oneri\Application\Services\Telematico\TracciatoRichiestaPrecompilata;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Core\HttpClasses\Response;
use SismaFramework\Orm\CustomTypes\SismaDate;

class RichiestaPrecompilataController extends OneriController
{

    public function index(): Response
    {
        $this->vars['richieste'] = iterator_to_array((new RichiestaPrecompilataModel($this->dataMapper))->getElenco($this->studio));
        $this->vars['pageTitle'] = 'Richieste della precompilata';
        $this->vars['briciole'] = ['Oneri' => '/contribuente-oneri/index', 'Richieste della precompilata' => null];
        return $this->render->generateView('richiestaPrecompilata/index', $this->vars);
    }

    public function create(Request $request): Response
    {
        $richiesta = new RichiestaPrecompilata($this->dataMapper);
        $richiesta->studio = $this->studio;
        $richiesta->anno = self::normalizzaAnno(0);
        $richiesta->modello = ModelloPrecompilata::modello730;
        $richiesta->tipoRichiedente = TipoRichiedente::intermediario;
        $predefinito = (new IntermediarioModel($this->dataMapper))->getPredefinito($this->studio);
        if ($predefinito !== null) {
            $richiesta->richiedente = $predefinito;
        }
        return $this->gestisci($request, $richiesta, 'Nuova richiesta');
    }

    public function update(Request $request, RichiestaPrecompilata $richiesta): Response
    {
        $this->autorizzaStudio($richiesta->studio);
        if ($richiesta->isModificabile() === false) {
            return $this->vaiAllaRichiesta($richiesta);
        }
        return $this->gestisci($request, $richiesta, 'Richiesta');
    }

    public function show(RichiestaPrecompilata $richiesta, string $testo = ''): Response
    {
        $this->autorizzaStudio($richiesta->studio);
        $contribuenti = $this->getContribuenti($richiesta);
        $this->vars += [
            'richiesta' => $richiesta,
            'contribuenti' => $contribuenti,
            'errori' => (new GeneratoreRichiestaPrecompilata())->getErrori($richiesta, $contribuenti),
            'testo' => $testo,
            'candidati' => $richiesta->isModificabile() && ($testo !== '') ? $this->getCandidati($richiesta, $testo, $contribuenti) : [],
            'pageTitle' => 'Richiesta ' . $richiesta->modello->getLabel() . ' ' . ($richiesta->anno + 1),
        ];
        $this->vars['briciole'] = ['Oneri' => '/contribuente-oneri/index', 'Richieste della precompilata' => '/richiesta-precompilata/index', $this->vars['pageTitle'] => null];
        return $this->render->generateView('richiestaPrecompilata/show', $this->vars);
    }

    public function aggiungi(Request $request, RichiestaPrecompilata $richiesta): Response
    {
        $this->autorizzaStudio($richiesta->studio);
        $this->verificaCsrf($request);
        if ($richiesta->isModificabile() === false) {
            return $this->vaiAllaRichiesta($richiesta);
        }
        $presenti = array_map(fn(ContribuenteRichiesta $contribuente) => $contribuente->soggetto->id, $this->getContribuenti($richiesta));
        $soggettoModel = new SoggettoModel($this->dataMapper);
        $aggiunti = 0;
        $primaTransazione = $this->dataMapper->startTransaction();
        foreach ((array) ($request->input['soggetti'] ?? []) as $id) {
            $soggetto = $soggettoModel->getEntityById((int) $id);
            if (($soggetto instanceof Soggetto === false) || ($soggetto->studio->id !== $this->studio->id) || in_array($soggetto->id, $presenti, true)) {
                continue;
            }
            if ($this->aggiungiContribuente($richiesta, $soggetto)) {
                $presenti[] = $soggetto->id;
                $aggiunti++;
            }
        }
        $this->dataMapper->commitTransaction($primaTransazione);
        if ($aggiunti > 0) {
            $this->aggiungiMessaggio('Aggiunti ' . $aggiunti . ' contribuenti.');
        }
        return $this->vaiAllaRichiesta($richiesta);
    }

    public function contribuente(Request $request, ContribuenteRichiesta $contribuente): Response
    {
        $richiesta = $contribuente->richiestaPrecompilata;
        $this->autorizzaStudio($richiesta->studio);
        if ($richiesta->isModificabile() === false) {
            return $this->vaiAllaRichiesta($richiesta);
        }
        $form = new ContribuenteRichiestaForm($contribuente);
        if ($this->isInvioValido($request, $form)) {
            $this->dataMapper->save($form->resolveEntity());
            $this->aggiungiMessaggio('Dati del contribuente salvati.');
            return $this->vaiAllaRichiesta($richiesta);
        }
        $this->impostaVariabiliForm($form, $contribuente);
        $deleghe = [];
        foreach ((new DelegaPrecompilataModel($this->dataMapper))->getElenco($contribuente->soggetto) as $delega) {
            $deleghe[$delega->id] = $delega->getEtichetta();
        }
        $this->vars += [
            'contribuente' => $contribuente,
            'richiesta' => $richiesta,
            'deleghe' => $deleghe,
            'pageTitle' => $contribuente->soggetto->nominativo,
        ];
        $this->vars['briciole'] = ['Oneri' => '/contribuente-oneri/index', 'Richieste della precompilata' => '/richiesta-precompilata/index',
            'Richiesta ' . ($richiesta->anno + 1) => '/richiesta-precompilata/show/richiesta/' . $richiesta->id, $contribuente->soggetto->nominativo => null];
        return $this->render->generateView('richiestaPrecompilata/contribuente', $this->vars, $form->getResponseType());
    }

    public function togli(Request $request, ContribuenteRichiesta $contribuente): Response
    {
        $richiesta = $contribuente->richiestaPrecompilata;
        $this->autorizzaStudio($richiesta->studio);
        $this->verificaCsrf($request);
        if ($richiesta->isModificabile()) {
            $this->dataMapper->delete($contribuente);
            $this->aggiungiMessaggio('Contribuente tolto dalla richiesta.');
        }
        return $this->vaiAllaRichiesta($richiesta);
    }

    public function scarica(RichiestaPrecompilata $richiesta): Response
    {
        $this->autorizzaStudio($richiesta->studio);
        $contribuenti = $this->getContribuenti($richiesta);
        $generatore = new GeneratoreRichiestaPrecompilata();
        if ($generatore->getErrori($richiesta, $contribuenti) !== []) {
            $this->aggiungiMessaggio('Correggi gli errori indicati prima di generare il file.', 'danger');
            return $this->vaiAllaRichiesta($richiesta);
        }
        $this->vars += ['contenuto' => $generatore->genera($richiesta, $contribuenti), 'nomeFile' => $generatore->getNomeFile($richiesta), 'tipoMime' => 'text/plain; charset=US-ASCII'];
        return $this->render->generateData('commonParts/scarica', $this->vars);
    }

    public function inviata(Request $request, RichiestaPrecompilata $richiesta): Response
    {
        $this->autorizzaStudio($richiesta->studio);
        $this->verificaCsrf($request);
        $testo = trim((string) ($request->input['protocollo'] ?? ''));
        $protocollo = RichiestaPrecompilata::normalizzaProtocollo($testo);
        if (($testo !== '') && ($protocollo === null)) {
            $this->aggiungiMessaggio('Protocollo telematico non valido: 17 cifre, seguite dalle 6 del progressivo (es. 26042012345678901-000001).', 'warning');
            return $this->vaiAllaRichiesta($richiesta);
        }
        $richiesta->stato = StatoRichiesta::inviata;
        $richiesta->dataInvio = new SismaDate();
        $richiesta->protocollo = $protocollo;
        $this->dataMapper->save($richiesta);
        $this->aggiungiMessaggio('Richiesta segnata come inviata. Quando arrivano le precompilate, importale dal contribuente o da Importa precompilata.');
        return $this->vaiAllaRichiesta($richiesta);
    }

    public function annullamento(RichiestaPrecompilata $richiesta): Response
    {
        $this->autorizzaStudio($richiesta->studio);
        $generatore = new GeneratoreRichiestaPrecompilata();
        $errori = $generatore->getErroriAnnullamento($richiesta);
        if ($errori !== []) {
            $this->aggiungiMessaggio(implode(' ', $errori), 'danger');
            return $this->vaiAllaRichiesta($richiesta);
        }
        $this->vars += ['contenuto' => $generatore->generaAnnullamento($richiesta), 'nomeFile' => $generatore->getNomeFileAnnullamento($richiesta), 'tipoMime' => 'text/plain; charset=US-ASCII'];
        return $this->render->generateData('commonParts/scarica', $this->vars);
    }

    public function annullata(Request $request, RichiestaPrecompilata $richiesta): Response
    {
        $this->autorizzaStudio($richiesta->studio);
        $this->verificaCsrf($request);
        if ($richiesta->isAnnullabile()) {
            $richiesta->stato = StatoRichiesta::annullata;
            $this->dataMapper->save($richiesta);
            $this->aggiungiMessaggio('Richiesta segnata come annullata: per richiedere di nuovo le precompilate riportala in bozza e trasmettila con un nuovo file.');
        }
        return $this->vaiAllaRichiesta($richiesta);
    }

    public function riportaBozza(Request $request, RichiestaPrecompilata $richiesta): Response
    {
        $this->autorizzaStudio($richiesta->studio);
        $this->verificaCsrf($request);
        $richiesta->stato = StatoRichiesta::bozza;
        $richiesta->dataInvio = null;
        $richiesta->protocollo = null;
        $this->dataMapper->save($richiesta);
        $this->aggiungiMessaggio('Richiesta riportata in bozza.');
        return $this->vaiAllaRichiesta($richiesta);
    }

    public function delete(Request $request, RichiestaPrecompilata $richiesta): Response
    {
        $this->autorizzaStudio($richiesta->studio);
        $this->verificaCsrf($request);
        $this->dataMapper->delete($richiesta);
        $this->aggiungiMessaggio('Richiesta eliminata.');
        return $this->router->redirect('richiesta-precompilata/index');
    }

    private function gestisci(Request $request, RichiestaPrecompilata $richiesta, string $titolo): Response
    {
        $form = new RichiestaPrecompilataForm($richiesta);
        if ($this->isInvioValido($request, $form)) {
            $salvata = $form->resolveEntity();
            $this->dataMapper->save($salvata);
            $this->aggiungiMessaggio('Richiesta salvata.');
            return $this->vaiAllaRichiesta($salvata);
        }
        $this->impostaVariabiliForm($form, $richiesta);
        $intermediari = [];
        foreach ((new IntermediarioModel($this->dataMapper))->getElenco($this->studio) as $intermediario) {
            $intermediari[$intermediario->id] = $intermediario->getEtichetta();
        }
        $this->vars += [
            'richiesta' => $richiesta,
            'intermediari' => $intermediari,
            'modelli' => ModelloPrecompilata::cases(),
            'tipiRichiedente' => TipoRichiedente::cases(),
            'anni' => self::getAnni(),
            'pageTitle' => $titolo,
        ];
        $this->vars['briciole'] = ['Oneri' => '/contribuente-oneri/index', 'Richieste della precompilata' => '/richiesta-precompilata/index', $titolo => null];
        return $this->render->generateView('richiestaPrecompilata/form', $this->vars, $form->getResponseType());
    }

    private function aggiungiContribuente(RichiestaPrecompilata $richiesta, Soggetto $soggetto): bool
    {
        $delega = (new DelegaPrecompilataModel($this->dataMapper))->getUltima($soggetto);
        if ($delega === null) {
            $this->aggiungiMessaggio($soggetto->nominativo . ': manca la delega alla consultazione della precompilata.', 'warning');
            return false;
        }
        $contribuente = new ContribuenteRichiesta($this->dataMapper);
        $contribuente->richiestaPrecompilata = $richiesta;
        $contribuente->soggetto = $soggetto;
        $contribuente->delegaPrecompilata = $delega;
        $precedente = (new DichiarazioniPrecedenti($this->dataMapper))->trova($soggetto, $richiesta->anno - 1);
        if ($precedente === null) {
            $this->aggiungiMessaggio($soggetto->nominativo . ': dichiarazione dell\'anno ' . ($richiesta->anno - 1) . ' non trovata, indica reddito e rigo differenza o l\'assenza della dichiarazione.', 'info');
        } else {
            $contribuente->redditoComplessivo = $precedente->redditoComplessivo;
            $contribuente->rigoDifferenza = $precedente->rigoDifferenza;
        }
        $this->dataMapper->save($contribuente);
        return true;
    }

    private function getContribuenti(RichiestaPrecompilata $richiesta): array
    {
        return iterator_to_array((new ContribuenteRichiestaModel($this->dataMapper))->getElenco($richiesta), false);
    }

    private function getCandidati(RichiestaPrecompilata $richiesta, string $testo, array $contribuenti): array
    {
        $presenti = array_map(fn(ContribuenteRichiesta $contribuente) => $contribuente->soggetto->id, $contribuenti);
        $delegaModel = new DelegaPrecompilataModel($this->dataMapper);
        $candidati = [];
        foreach ((new SoggettoModel($this->dataMapper))->cerca($this->studio, $testo, TipoSoggetto::personaFisica, null, null, 0, TracciatoRichiestaPrecompilata::CONTRIBUENTI_PER_MODULO * 5) as $soggetto) {
            if (in_array($soggetto->id, $presenti, true) === false) {
                $candidati[] = ['soggetto' => $soggetto, 'delega' => $delegaModel->getUltima($soggetto)];
            }
        }
        return $candidati;
    }

    private function vaiAllaRichiesta(RichiestaPrecompilata $richiesta): Response
    {
        return $this->router->redirect('richiesta-precompilata/show/richiesta/' . $richiesta->id);
    }
}

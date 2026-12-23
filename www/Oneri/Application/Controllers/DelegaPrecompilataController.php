<?php

namespace Oneri\Application\Controllers;

use Anagrafica\Application\Entities\Soggetto;
use Anagrafica\Application\Models\DocumentoIdentitaModel;
use Oneri\Application\BaseClasses\OneriController;
use Oneri\Application\Entities\DelegaPrecompilata;
use Oneri\Application\Entities\FileAllegato;
use Oneri\Application\Enumerations\TipoFirmaDelega;
use Oneri\Application\Forms\DelegaPrecompilataForm;
use Oneri\Application\Models\ContribuenteRichiestaModel;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Core\HttpClasses\Response;

class DelegaPrecompilataController extends OneriController
{

    public function create(Request $request, Soggetto $soggetto, int $anno = 0): Response
    {
        $this->autorizzaSoggetto($soggetto);
        $delega = new DelegaPrecompilata($this->dataMapper);
        $delega->studio = $this->studio;
        $delega->soggetto = $soggetto;
        return $this->gestisci($request, $delega, self::normalizzaAnno($anno), 'Nuova delega');
    }

    public function update(Request $request, DelegaPrecompilata $delega, int $anno = 0): Response
    {
        $this->autorizzaSoggetto($delega->soggetto);
        return $this->gestisci($request, $delega, self::normalizzaAnno($anno), 'Delega ' . $delega->numero);
    }

    public function delete(Request $request, DelegaPrecompilata $delega, int $anno = 0): Response
    {
        $this->autorizzaSoggetto($delega->soggetto);
        $this->verificaCsrf($request);
        if ((new ContribuenteRichiestaModel($this->dataMapper))->countByDelegaPrecompilata($delega) > 0) {
            $this->aggiungiMessaggio('La delega è usata in una richiesta della precompilata: toglila prima dalla richiesta.', 'warning');
            return $this->vaiAlContribuente($delega->soggetto, self::normalizzaAnno($anno));
        }
        $file = $delega->fileAllegato;
        $primaTransazione = $this->dataMapper->startTransaction();
        $this->dataMapper->delete($delega);
        if ($file !== null) {
            $this->dataMapper->delete($file);
        }
        $this->dataMapper->commitTransaction($primaTransazione);
        $this->aggiungiMessaggio('Delega eliminata.');
        return $this->vaiAlContribuente($delega->soggetto, self::normalizzaAnno($anno));
    }

    public function scarica(DelegaPrecompilata $delega): Response
    {
        $this->autorizzaSoggetto($delega->soggetto);
        if ($delega->fileAllegato === null) {
            return $this->vaiAlContribuente($delega->soggetto, self::normalizzaAnno(0));
        }
        $this->vars += ['contenuto' => $delega->fileAllegato->getContenutoBinario(), 'nomeFile' => $delega->nomeFile, 'tipoMime' => 'application/pdf'];
        return $this->render->generateData('commonParts/scarica', $this->vars);
    }

    private function gestisci(Request $request, DelegaPrecompilata $delega, int $anno, string $titolo): Response
    {
        $form = new DelegaPrecompilataForm($delega);
        if ($this->isInvioValido($request, $form)) {
            $salvata = $this->salva($request, $form->resolveEntity());
            if ($salvata) {
                return $this->vaiAlContribuente($delega->soggetto, $anno);
            }
        }
        $this->impostaVariabiliForm($form, $delega);
        $documenti = [];
        foreach ((new DocumentoIdentitaModel($this->dataMapper))->getElenco($delega->soggetto) as $documento) {
            $documenti[$documento->id] = $documento->tipoDocumento->getLabel() . ' n. ' . $documento->numero . ($documento->isScaduto() ? ' (scaduto)' : '');
        }
        $this->vars += [
            'delega' => $delega,
            'soggetto' => $delega->soggetto,
            'anno' => $anno,
            'documenti' => $documenti,
            'tipiFirma' => TipoFirmaDelega::cases(),
            'pageTitle' => $titolo,
        ];
        $this->impostaBricioleContribuente($delega->soggetto, $anno, $titolo);
        return $this->render->generateView('delegaPrecompilata/form', $this->vars, $form->getResponseType());
    }

    private function salva(Request $request, DelegaPrecompilata $delega): bool
    {
        try {
            $pdf = $this->leggiAllegato($request, 'pdf', ['application/pdf']);
        } catch (\UnexpectedValueException $errore) {
            $this->aggiungiMessaggio($errore->getMessage(), 'danger');
            return false;
        }
        if (($pdf === null) && ($delega->fileAllegato === null)) {
            $this->aggiungiMessaggio('Carica il PDF della delega firmata: serve per l\'impronta da indicare nella richiesta.', 'danger');
            return false;
        }
        $primaTransazione = $this->dataMapper->startTransaction();
        $vecchio = null;
        if ($pdf !== null) {
            $vecchio = $delega->fileAllegato;
            $delega->fileAllegato = FileAllegato::daContenuto($pdf['contenuto'], $this->dataMapper);
            $delega->nomeFile = $pdf['nomeFile'];
            $delega->impronta = hash('sha256', $pdf['contenuto']);
            $this->dataMapper->save($delega->fileAllegato);
        }
        $this->dataMapper->save($delega);
        if ($vecchio !== null) {
            $this->dataMapper->delete($vecchio);
        }
        $this->dataMapper->commitTransaction($primaTransazione);
        $this->aggiungiMessaggio('Delega salvata.');
        return true;
    }
}

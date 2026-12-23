<?php

namespace Oneri\Application\Controllers;

use Anagrafica\Application\Entities\Soggetto;
use Oneri\Application\BaseClasses\OneriController;
use Oneri\Application\Entities\FileAllegato;
use Oneri\Application\Entities\Spesa;
use Oneri\Application\Enumerations\MetodoPagamento;
use Oneri\Application\Forms\SpesaForm;
use Oneri\Application\Models\TipoSpesaModel;
use Oneri\Application\Services\FamiliariContribuente;
use Oneri\Application\Services\ProposteDocumenti;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Core\HttpClasses\Response;

class SpesaController extends OneriController
{

    public function create(Request $request, Soggetto $soggetto, int $anno): Response
    {
        $this->autorizzaSoggetto($soggetto);
        $spesa = new Spesa($this->dataMapper);
        $spesa->studio = $this->studio;
        $spesa->soggetto = $soggetto;
        $spesa->anno = self::normalizzaAnno($anno);
        return $this->gestisci($request, $spesa, 'Nuova spesa');
    }

    public function update(Request $request, Spesa $spesa): Response
    {
        $this->autorizzaSoggetto($spesa->soggetto);
        return $this->gestisci($request, $spesa, 'Spesa');
    }

    public function delete(Request $request, Spesa $spesa): Response
    {
        $this->autorizzaSoggetto($spesa->soggetto);
        $this->verificaCsrf($request);
        $file = $spesa->fileAllegato;
        $primaTransazione = $this->dataMapper->startTransaction();
        $this->dataMapper->delete($spesa);
        if ($file !== null) {
            $this->dataMapper->delete($file);
        }
        $this->dataMapper->commitTransaction($primaTransazione);
        $this->aggiungiMessaggio('Spesa eliminata.');
        return $this->vaiAlContribuente($spesa->soggetto, $spesa->anno);
    }

    public function scarica(Spesa $spesa): Response
    {
        $this->autorizzaSoggetto($spesa->soggetto);
        if ($spesa->fileAllegato === null) {
            return $this->vaiAlContribuente($spesa->soggetto, $spesa->anno);
        }
        $this->vars += ['contenuto' => $spesa->fileAllegato->getContenutoBinario(), 'nomeFile' => $spesa->nomeFileAllegato, 'tipoMime' => $spesa->tipoMimeAllegato];
        return $this->render->generateData('commonParts/scarica', $this->vars);
    }

    private function gestisci(Request $request, Spesa $spesa, string $titolo): Response
    {
        $nuova = isset($spesa->id) === false;
        $familiari = (new FamiliariContribuente($this->dataMapper))->getFamiliari($spesa->soggetto);
        $form = (new SpesaForm($spesa))->impostaFamiliari($familiari);
        if ($this->isInvioValido($request, $form)) {
            return $this->salva($request, $form->resolveEntity(), $nuova);
        }
        $this->impostaVariabiliForm($form, $spesa);
        $this->vars += [
            'spesa' => $spesa,
            'soggetto' => $spesa->soggetto,
            'anno' => $spesa->anno,
            'tipiSpesa' => $this->getScelteTipi($spesa->anno),
            'familiari' => (new FamiliariContribuente($this->dataMapper))->getScelte($spesa->soggetto),
            'metodiPagamento' => MetodoPagamento::cases(),
            'pageTitle' => $titolo . ' ' . $spesa->anno,
        ];
        $this->impostaBricioleContribuente($spesa->soggetto, $spesa->anno, $titolo);
        return $this->render->generateView('spesa/form', $this->vars, $form->getResponseType());
    }

    private function salva(Request $request, Spesa $spesa, bool $nuova): Response
    {
        try {
            $allegato = $this->leggiAllegato($request, 'allegato');
        } catch (\UnexpectedValueException $errore) {
            $this->aggiungiMessaggio($errore->getMessage(), 'warning');
            $allegato = null;
        }
        $primaTransazione = $this->dataMapper->startTransaction();
        if ($allegato !== null) {
            $vecchio = $spesa->fileAllegato;
            $spesa->fileAllegato = FileAllegato::daContenuto($allegato['contenuto'], $this->dataMapper);
            $spesa->nomeFileAllegato = $allegato['nomeFile'];
            $spesa->tipoMimeAllegato = $allegato['tipoMime'];
            $this->dataMapper->save($spesa->fileAllegato);
        }
        $this->dataMapper->save($spesa);
        if (isset($vecchio)) {
            $this->dataMapper->delete($vecchio);
        }
        $consegnato = $nuova && (new ProposteDocumenti($this->dataMapper))->segnaConsegnato($spesa);
        $this->dataMapper->commitTransaction($primaTransazione);
        $this->aggiungiMessaggio('Spesa salvata' . ($consegnato ? ': il documento richiesto è segnato come consegnato.' : '.'));
        if (($request->input['salvaENuova'] ?? '') === '1') {
            return $this->router->redirect('spesa/create/soggetto/' . $spesa->soggetto->id . '/anno/' . $spesa->anno);
        }
        return $this->vaiAlContribuente($spesa->soggetto, $spesa->anno);
    }

    private function getScelteTipi(int $anno): array
    {
        $scelte = [];
        foreach ((new TipoSpesaModel($this->dataMapper))->getValidiNellAnno($anno) as $tipo) {
            $scelte[$tipo->id] = $tipo->getEtichetta();
        }
        return $scelte;
    }
}

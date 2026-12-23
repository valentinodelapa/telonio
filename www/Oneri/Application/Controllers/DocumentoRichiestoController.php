<?php

namespace Oneri\Application\Controllers;

use Anagrafica\Application\Entities\Soggetto;
use Oneri\Application\BaseClasses\OneriController;
use Oneri\Application\Entities\DocumentoRichiesto;
use Oneri\Application\Enumerations\StatoDocumento;
use Oneri\Application\Forms\DocumentoRichiestoForm;
use Oneri\Application\Models\TipoSpesaModel;
use Oneri\Application\Services\FamiliariContribuente;
use Oneri\Application\Services\ProposteDocumenti;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Core\HttpClasses\Response;
use SismaFramework\Orm\CustomTypes\SismaDate;

class DocumentoRichiestoController extends OneriController
{

    public function create(Request $request, Soggetto $soggetto, int $anno): Response
    {
        $this->autorizzaSoggetto($soggetto);
        $documento = new DocumentoRichiesto($this->dataMapper);
        $documento->raccoltaDocumenti = (new ProposteDocumenti($this->dataMapper))->getRaccolta($soggetto, self::normalizzaAnno($anno));
        return $this->gestisci($request, $documento, 'Nuovo documento');
    }

    public function update(Request $request, DocumentoRichiesto $documento): Response
    {
        $this->autorizzaSoggetto($documento->raccoltaDocumenti->soggetto);
        return $this->gestisci($request, $documento, 'Documento');
    }

    public function stato(Request $request, DocumentoRichiesto $documento): Response
    {
        $raccolta = $documento->raccoltaDocumenti;
        $this->autorizzaSoggetto($raccolta->soggetto);
        $this->verificaCsrf($request);
        $stato = StatoDocumento::tryFrom((string) ($request->input['stato'] ?? ''));
        if ($stato !== null) {
            $documento->stato = $stato;
            $documento->dataConsegna = $stato === StatoDocumento::consegnato ? ($documento->dataConsegna ?? new SismaDate()) : null;
            $this->dataMapper->save($documento);
        }
        return $this->vaiAllaRaccolta($documento);
    }

    public function delete(Request $request, DocumentoRichiesto $documento): Response
    {
        $this->autorizzaSoggetto($documento->raccoltaDocumenti->soggetto);
        $this->verificaCsrf($request);
        $this->dataMapper->delete($documento);
        $this->aggiungiMessaggio('Documento tolto dalla raccolta.');
        return $this->vaiAllaRaccolta($documento);
    }

    private function gestisci(Request $request, DocumentoRichiesto $documento, string $titolo): Response
    {
        $raccolta = $documento->raccoltaDocumenti;
        $familiari = new FamiliariContribuente($this->dataMapper);
        $form = (new DocumentoRichiestoForm($documento))->impostaFamiliari($familiari->getFamiliari($raccolta->soggetto));
        if ($this->isInvioValido($request, $form)) {
            $primaTransazione = $this->dataMapper->startTransaction();
            $this->dataMapper->save($raccolta);
            $this->dataMapper->save($form->resolveEntity());
            $this->dataMapper->commitTransaction($primaTransazione);
            $this->aggiungiMessaggio('Documento salvato.');
            return $this->vaiAllaRaccolta($documento);
        }
        $this->impostaVariabiliForm($form, $documento);
        $tipi = [];
        foreach ((new TipoSpesaModel($this->dataMapper))->getValidiNellAnno($raccolta->anno) as $tipo) {
            $tipi[$tipo->id] = $tipo->getEtichetta();
        }
        $this->vars += [
            'documento' => $documento,
            'soggetto' => $raccolta->soggetto,
            'anno' => $raccolta->anno,
            'tipiSpesa' => $tipi,
            'familiari' => $familiari->getScelte($raccolta->soggetto),
            'stati' => StatoDocumento::cases(),
            'pageTitle' => $titolo,
        ];
        $this->impostaBricioleContribuente($raccolta->soggetto, $raccolta->anno, $titolo);
        return $this->render->generateView('documentoRichiesto/form', $this->vars, $form->getResponseType());
    }

    private function vaiAllaRaccolta(DocumentoRichiesto $documento): Response
    {
        $raccolta = $documento->raccoltaDocumenti;
        return $this->router->redirect('raccolta-documenti/show/soggetto/' . $raccolta->soggetto->id . '/anno/' . $raccolta->anno);
    }
}

<?php

namespace Oneri\Application\Controllers;

use Anagrafica\Application\Entities\Soggetto;
use Oneri\Application\BaseClasses\OneriController;
use Oneri\Application\Enumerations\StatoDocumento;
use Oneri\Application\Forms\RaccoltaDocumentiForm;
use Oneri\Application\Models\DocumentoRichiestoModel;
use Oneri\Application\Services\ProposteDocumenti;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Core\HttpClasses\Response;

class RaccoltaDocumentiController extends OneriController
{

    public function show(Request $request, Soggetto $soggetto, int $anno): Response
    {
        $this->autorizzaSoggetto($soggetto);
        $anno = self::normalizzaAnno($anno);
        $raccolta = (new ProposteDocumenti($this->dataMapper))->getRaccolta($soggetto, $anno);
        $form = new RaccoltaDocumentiForm($raccolta);
        if ($this->isInvioValido($request, $form)) {
            $this->dataMapper->save($form->resolveEntity());
            $this->aggiungiMessaggio('Raccolta dei documenti salvata.');
            return $this->router->redirect('raccolta-documenti/show/soggetto/' . $soggetto->id . '/anno/' . $anno);
        }
        $this->impostaVariabiliForm($form, $raccolta);
        $documenti = isset($raccolta->id) ? iterator_to_array((new DocumentoRichiestoModel($this->dataMapper))->getElenco($raccolta)) : [];
        $this->vars += [
            'soggetto' => $soggetto,
            'anno' => $anno,
            'raccolta' => $raccolta,
            'documenti' => $documenti,
            'conteggio' => ProposteDocumenti::conteggio($documenti),
            'stati' => StatoDocumento::cases(),
            'pageTitle' => 'Documenti da raccogliere ' . $anno,
        ];
        $this->impostaBricioleContribuente($soggetto, $anno, 'Documenti');
        return $this->render->generateView('raccoltaDocumenti/show', $this->vars, $form->getResponseType());
    }

    public function proponi(Request $request, Soggetto $soggetto, int $anno): Response
    {
        $this->autorizzaSoggetto($soggetto);
        $this->verificaCsrf($request);
        $anno = self::normalizzaAnno($anno);
        $primaTransazione = $this->dataMapper->startTransaction();
        $aggiunti = (new ProposteDocumenti($this->dataMapper))->proponiDallAnnoPrecedente($soggetto, $anno);
        $this->dataMapper->commitTransaction($primaTransazione);
        $this->aggiungiMessaggio($aggiunti === 0 ? 'Nessun documento nuovo da proporre dall\'anno ' . ($anno - 1) . '.' : 'Proposti ' . $aggiunti . ' documenti dall\'anno ' . ($anno - 1) . '.', $aggiunti === 0 ? 'info' : 'success');
        return $this->router->redirect('raccolta-documenti/show/soggetto/' . $soggetto->id . '/anno/' . $anno);
    }

    public function stampa(Soggetto $soggetto, int $anno): Response
    {
        $this->autorizzaSoggetto($soggetto);
        $anno = self::normalizzaAnno($anno);
        $raccolta = (new ProposteDocumenti($this->dataMapper))->getRaccolta($soggetto, $anno);
        $documenti = isset($raccolta->id) ? iterator_to_array((new DocumentoRichiestoModel($this->dataMapper))->getElenco($raccolta)) : [];
        $this->vars += [
            'soggetto' => $soggetto,
            'anno' => $anno,
            'raccolta' => $raccolta,
            'documenti' => array_values(array_filter($documenti, fn($documento) => $documento->stato->isAperto())),
            'pageTitle' => 'Documenti da consegnare per la dichiarazione ' . ($anno + 1),
        ];
        return $this->render->generateView('raccoltaDocumenti/stampa', $this->vars);
    }
}

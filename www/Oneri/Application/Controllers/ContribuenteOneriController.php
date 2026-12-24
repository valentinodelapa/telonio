<?php

namespace Oneri\Application\Controllers;

use Anagrafica\Application\Entities\Soggetto;
use Anagrafica\Application\Enumerations\TipoSoggetto;
use Anagrafica\Application\Models\SoggettoModel;
use Oneri\Application\BaseClasses\OneriController;
use Oneri\Application\Models\DelegaPrecompilataModel;
use Oneri\Application\Models\DocumentoRichiestoModel;
use Oneri\Application\Models\PrecompilataModel;
use Oneri\Application\Models\RaccoltaDocumentiModel;
use Oneri\Application\Models\SpesaModel;
use Oneri\Application\Services\ProposteDocumenti;
use Oneri\Application\Services\RiepilogoOneri;
use SismaFramework\Core\HttpClasses\Response;

class ContribuenteOneriController extends OneriController
{

    private const RISULTATI_PER_PAGINA = 25;

    public function index(string $testo = '', bool $tutti = false, int $pagina = 1, int $anno = 0): Response
    {
        $anno = self::normalizzaAnno($anno);
        $soggettoModel = new SoggettoModel($this->dataMapper);
        $totale = $soggettoModel->contaRisultati($this->studio, $testo, TipoSoggetto::personaFisica, null, $tutti === false);
        $pagine = max(1, (int) ceil($totale / self::RISULTATI_PER_PAGINA));
        $pagina = min(max(1, $pagina), $pagine);
        $spesaModel = new SpesaModel($this->dataMapper);
        $contribuenti = [];
        foreach ($soggettoModel->cerca($this->studio, $testo, TipoSoggetto::personaFisica, null, $tutti === false, ($pagina - 1) * self::RISULTATI_PER_PAGINA, self::RISULTATI_PER_PAGINA) as $soggetto) {
            $spese = iterator_to_array($spesaModel->getPerAnno($soggetto, $anno));
            $contribuenti[] = ['soggetto' => $soggetto, 'numeroSpese' => count($spese), 'totale' => array_sum(array_map(fn($spesa) => $spesa->getImportoACarico(), $spese)),
                'daCompletare' => count(array_filter($spese, fn($spesa) => $spesa->daCompletare))];
        }
        $this->vars += ['contribuenti' => $contribuenti, 'totale' => $totale, 'pagina' => $pagina, 'pagine' => $pagine, 'testo' => $testo,
            'inclusiTutti' => $tutti, 'anno' => $anno, 'anni' => self::getAnni(), 'briciole' => ['Oneri' => null]];
        return $this->render->generateView('contribuenteOneri/index', $this->vars);
    }

    public function show(Soggetto $soggetto, int $anno = 0): Response
    {
        $this->autorizzaSoggetto($soggetto);
        $anno = self::normalizzaAnno($anno);
        $riepilogo = new RiepilogoOneri($this->dataMapper);
        $raccolta = (new RaccoltaDocumentiModel($this->dataMapper))->getPerAnno($soggetto, $anno);
        $this->vars += [
            'soggetto' => $soggetto,
            'anno' => $anno,
            'anni' => self::getAnni(),
            'spese' => iterator_to_array((new SpesaModel($this->dataMapper))->getPerAnno($soggetto, $anno)),
            'voci' => $riepilogo->getVoci($soggetto, $anno),
            'avvisi' => $riepilogo->getAvvisi(),
            'raccolta' => $raccolta,
            'conteggioDocumenti' => $raccolta === null ? null : ProposteDocumenti::conteggio((new DocumentoRichiestoModel($this->dataMapper))->getElenco($raccolta)),
            'deleghe' => iterator_to_array((new DelegaPrecompilataModel($this->dataMapper))->getElenco($soggetto)),
            'precompilata' => (new PrecompilataModel($this->dataMapper))->getPerAnno($soggetto, $anno),
            'pageTitle' => $soggetto->nominativo . ' · Oneri ' . $anno,
        ];
        $this->impostaBricioleContribuente($soggetto, $anno);
        return $this->render->generateView('contribuenteOneri/show', $this->vars);
    }
}

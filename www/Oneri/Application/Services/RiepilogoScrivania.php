<?php

namespace Oneri\Application\Services;

use Oneri\Application\Models\SpesaModel;
use SismaFramework\Orm\HelperClasses\DataMapper;
use Telonio\Application\Entities\Studio;

class RiepilogoScrivania
{

    public function __construct(private DataMapper $dataMapper = new DataMapper())
    {

    }

    public function getIndicatori(Studio $studio): array
    {
        $anno = (int) date('Y') - 1;
        $spesaModel = new SpesaModel($this->dataMapper);
        return [
            'Spese ' . $anno => $spesaModel->contaPerAnno($studio, $anno),
            'Spese ' . ($anno + 1) => $spesaModel->contaPerAnno($studio, $anno + 1),
            'Documenti da completare' => $spesaModel->contaDaCompletare($studio),
        ];
    }
}

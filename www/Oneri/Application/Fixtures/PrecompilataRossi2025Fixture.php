<?php

namespace Oneri\Application\Fixtures;

use Anagrafica\Application\Fixtures\SoggettoRossiFixture;
use Oneri\Application\Entities\Precompilata;
use Oneri\Application\Entities\VocePrecompilata;
use Oneri\Application\Models\TipoSpesaModel;
use SismaFramework\Core\BaseClasses\BaseFixture;

class PrecompilataRossi2025Fixture extends BaseFixture
{

    private const VOCI = [1 => 916.0, 7 => 2140.0, 34 => 480.0, 61 => 350.0, 68 => 1500.0];

    #[\Override]
    protected function setDependencies(): void
    {
        $this->addDependency(SoggettoRossiFixture::class)
                ->addDependency(RichiestaPrecompilata2025Fixture::class);
    }

    #[\Override]
    public function setEntity(): void
    {
        $rossi = $this->getEntityByFixtureName(SoggettoRossiFixture::class);
        $precompilata = new Precompilata($this->dataMapper);
        $precompilata->studio = $rossi->studio;
        $precompilata->soggetto = $rossi;
        $precompilata->anno = 2025;
        $precompilata->nomeFile = 'CRF26_precompilate.zip';
        $this->dataMapper->save($precompilata);
        $tipoSpesaModel = new TipoSpesaModel($this->dataMapper);
        foreach (self::VOCI as $idTipo => $importo) {
            $voce = new VocePrecompilata($this->dataMapper);
            $voce->precompilata = $precompilata;
            $voce->tipoSpesa = $tipoSpesaModel->getEntityById($idTipo);
            $voce->importo = $importo;
            $this->dataMapper->save($voce);
        }
        $this->addEntity($precompilata);
    }
}

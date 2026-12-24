<?php

namespace Oneri\Application\Fixtures;

use Anagrafica\Application\Fixtures\SoggettoRossiFixture;
use Oneri\Application\HelperClasses\SpeseDemo;
use Oneri\Application\Models\TipoSpesaModel;
use Oneri\Application\Services\CaricamentoDocumenti;
use SismaFramework\Core\BaseClasses\BaseFixture;

class DocumentiCaricatiRossi2026Fixture extends BaseFixture
{

    private const TIPO_SANITARIE = 1;

    #[\Override]
    protected function setDependencies(): void
    {
        $this->addDependency(SoggettoRossiFixture::class)
                ->addDependency(RaccoltaDocumentiRossiFixture::class);
    }

    #[\Override]
    public function setEntity(): void
    {
        $rossi = $this->getEntityByFixtureName(SoggettoRossiFixture::class);
        $tipo = (new TipoSpesaModel($this->dataMapper))->getEntityById(self::TIPO_SANITARIE);
        $file = [];
        foreach (['scontrino_farmacia_2026-11-18.pdf' => 'Farmacia Centrale - scontrino parlante 18/11/2026 - euro 42,30', 'fattura_visita_oculistica.pdf' => 'Studio oculistico - fattura 311/2026 - visita 24/11/2026 - euro 130,00'] as $nomeFile => $testo) {
            $file[] = ['contenuto' => SpeseDemo::pdf($testo), 'nomeFile' => $nomeFile, 'tipoMime' => 'application/pdf'];
        }
        $caricate = (new CaricamentoDocumenti($this->dataMapper))->carica($rossi, 2026, $tipo, null, $file);
        $this->addEntity($caricate[0]);
    }
}

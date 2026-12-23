<?php

namespace Oneri\Application\Fixtures;

use Anagrafica\Application\Fixtures\SoggettoRossiFixture;
use Oneri\Application\Enumerations\MetodoPagamento;
use Oneri\Application\HelperClasses\SpeseDemo;
use SismaFramework\Core\BaseClasses\BaseFixture;

class SpeseRossi2025Fixture extends BaseFixture
{

    #[\Override]
    protected function setDependencies(): void
    {
        $this->addDependency(SoggettoRossiFixture::class);
    }

    #[\Override]
    public function setEntity(): void
    {
        $rossi = $this->getEntityByFixtureName(SoggettoRossiFixture::class);
        $demo = new SpeseDemo($this->dataMapper);
        $farmaci = $demo->documento($rossi, 2025, 1, 86.40, '2025-02-11', 'Farmaci da banco', MetodoPagamento::contanti);
        $farmaci->esenteTracciabilita = true;
        $farmaci->codiceFiscaleFornitore = '01234567890';
        $visita = $demo->documento($rossi, 2025, 1, 180.00, '2025-04-03', 'Visita cardiologica');
        $visita->numeroDocumento = '125/2025';
        $dentista = $demo->documento($rossi, 2025, 1, 650.00, '2025-10-21', 'Cure odontoiatriche', MetodoPagamento::contanti);
        $dentista->numeroDocumento = 'F-88';
        $dentista->note = 'Pagata in contanti: da verificare con il cliente se esiste un pagamento tracciabile.';
        $mutuo = $demo->riepilogo($rossi, 2025, 7, 2140.00, 'Certificazione della banca degli interessi passivi');
        $assicurazione = $demo->documento($rossi, 2025, 34, 480.00, '2025-06-30', 'Premio polizza vita (contratto del 2019)');
        $previdenza = $demo->riepilogo($rossi, 2025, 68, 1500.00, 'Contributi al fondo pensione aperto versati direttamente');
        $erogazione = $demo->documento($rossi, 2025, 72, 200.00, '2025-12-12', 'Erogazione liberale a ETS');
        $erogazione->codiceFiscaleFornitore = '97000000001';
        foreach ([$farmaci, $visita, $dentista, $mutuo, $assicurazione, $previdenza] as $spesa) {
            $this->dataMapper->save($spesa);
        }
        $this->addEntity($erogazione);
    }
}

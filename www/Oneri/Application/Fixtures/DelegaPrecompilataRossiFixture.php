<?php

namespace Oneri\Application\Fixtures;

use Anagrafica\Application\Fixtures\DocumentoRossiFixture;
use Anagrafica\Application\Fixtures\SoggettoRossiFixture;
use Oneri\Application\Entities\DelegaPrecompilata;
use Oneri\Application\Entities\FileAllegato;
use Oneri\Application\Enumerations\TipoFirmaDelega;
use Oneri\Application\HelperClasses\SpeseDemo;
use SismaFramework\Core\BaseClasses\BaseFixture;
use SismaFramework\Orm\CustomTypes\SismaDate;

class DelegaPrecompilataRossiFixture extends BaseFixture
{

    #[\Override]
    protected function setDependencies(): void
    {
        $this->addDependency(SoggettoRossiFixture::class)
                ->addDependency(DocumentoRossiFixture::class);
    }

    #[\Override]
    public function setEntity(): void
    {
        $rossi = $this->getEntityByFixtureName(SoggettoRossiFixture::class);
        $pdf = SpeseDemo::pdf('Delega alla consultazione della dichiarazione precompilata - ' . $rossi->nominativo);
        $file = FileAllegato::daContenuto($pdf, $this->dataMapper);
        $this->dataMapper->save($file);
        $delega = new DelegaPrecompilata($this->dataMapper);
        $delega->studio = $rossi->studio;
        $delega->soggetto = $rossi;
        $delega->numero = 'P2026-001';
        $delega->dataConferimento = new SismaDate('2026-02-10');
        $delega->tipoFirma = TipoFirmaDelega::autografa;
        $delega->documentoIdentita = $this->getEntityByFixtureName(DocumentoRossiFixture::class);
        $delega->fileAllegato = $file;
        $delega->nomeFile = 'delega-precompilata-rossi.pdf';
        $delega->impronta = hash('sha256', $pdf);
        $this->addEntity($delega);
    }
}

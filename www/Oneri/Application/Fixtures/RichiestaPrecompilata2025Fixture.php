<?php

namespace Oneri\Application\Fixtures;

use Anagrafica\Application\Fixtures\SoggettoRossiFixture;
use Deleghe\Application\Fixtures\IntermediarioStudioFixture;
use Oneri\Application\Entities\ContribuenteRichiesta;
use Oneri\Application\Entities\RichiestaPrecompilata;
use Oneri\Application\Enumerations\ModelloPrecompilata;
use Oneri\Application\Enumerations\StatoRichiesta;
use Oneri\Application\Enumerations\TipoRichiedente;
use SismaFramework\Core\BaseClasses\BaseFixture;
use SismaFramework\Orm\CustomTypes\SismaDate;

class RichiestaPrecompilata2025Fixture extends BaseFixture
{

    #[\Override]
    protected function setDependencies(): void
    {
        $this->addDependency(SoggettoRossiFixture::class)
                ->addDependency(IntermediarioStudioFixture::class)
                ->addDependency(DelegaPrecompilataRossiFixture::class);
    }

    #[\Override]
    public function setEntity(): void
    {
        $intermediario = $this->getEntityByFixtureName(IntermediarioStudioFixture::class);
        $richiesta = new RichiestaPrecompilata($this->dataMapper);
        $richiesta->studio = $intermediario->studio;
        $richiesta->anno = 2025;
        $richiesta->modello = ModelloPrecompilata::redditiPf;
        $richiesta->tipoRichiedente = TipoRichiedente::intermediario;
        $richiesta->richiedente = $intermediario;
        $richiesta->cellulare = '3331234567';
        $richiesta->stato = StatoRichiesta::inviata;
        $richiesta->dataInvio = new SismaDate('2026-04-20');
        $richiesta->protocollo = '26042012345678901-000001';
        $this->dataMapper->save($richiesta);
        $contribuente = new ContribuenteRichiesta($this->dataMapper);
        $contribuente->richiestaPrecompilata = $richiesta;
        $contribuente->soggetto = $this->getEntityByFixtureName(SoggettoRossiFixture::class);
        $contribuente->delegaPrecompilata = $this->getEntityByFixtureName(DelegaPrecompilataRossiFixture::class);
        $contribuente->redditoComplessivo = 41250;
        $contribuente->rigoDifferenza = -310;
        $this->addEntity($contribuente);
    }
}

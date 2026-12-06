<?php

namespace Dichiarativi\Tests;

use Dichiarativi\Application\Enumerations\FormatoCampo;
use Dichiarativi\Application\Enumerations\ModelloDichiarativo;
use Dichiarativi\Application\Services\QuadriDichiarazione;
use Dichiarativi\Application\Services\Redditi\CalcoloTerreni;
use Dichiarativi\Application\Services\Redditi\PropostaRedditi;
use Dichiarativi\Application\Services\Redditi\RigoTerreno;

/**
 * Caselle tolte a mano (valore vuoto e manuale): non mostrate come
 * spuntate e, nel quadro RA, valide nel calcolo dei redditi del terreno.
 */
class CaselleManualiTest extends DichiarativiTestCase
{

    private function quadriPf(): QuadriDichiarazione
    {
        $dichiarazione = $this->creaDichiarazione();
        $dichiarazione->modello = ModelloDichiarativo::redditiPf;
        return new QuadriDichiarazione($dichiarazione, $this->dataMapper, $this->getCatalogo(ModelloDichiarativo::redditiPf, 2026));
    }

    private function terreno(bool $imuNonDovuta, bool $iap): RigoTerreno
    {
        $rigo = new RigoTerreno('a', 100, 1, 80, 365, 100.0);
        $rigo->imuNonDovuta = $imuNonDovuta;
        $rigo->iap = $iap;
        return $rigo;
    }

    public function testCasellaToltaAManoNonMostrataComeSpuntata(): void
    {
        $quadri = $this->quadriPf();
        $quadri->proponi('RA001009', true);
        $quadri->imposta('RA001009', null);
        $this->assertSame('', $quadri->get('RA001009'));
        $this->assertSame('', FormatoCampo::casella->mostra($quadri->get('RA001009')));
        $this->assertSame('X', FormatoCampo::casella->mostra('1'));
    }

    public function testCaselleManualiNelCalcoloDeiTerreni(): void
    {
        // proposte spuntate dall'anagrafica, tolte a mano: dominicale sostituito dall'IMU (col. 13), agrario rivalutato (col. 12)
        $quadri = $this->quadriPf();
        $quadri->imposta('RA001009', null);
        $quadri->imposta('RA001010', null);
        $rigo = $this->terreno(true, true);
        PropostaRedditi::applicaCaselleManuali($quadri, [$rigo]);
        (new CalcoloTerreni())->calcola([$rigo]);
        $this->assertFalse($rigo->imuNonDovuta);
        $this->assertFalse($rigo->iap);
        $this->assertSame([12 => 177, 13 => 234], $rigo->redditi);
        // non proposte, spuntate a mano: colonne 14 e 15 dei coltivatori diretti
        $quadri = $this->quadriPf();
        $quadri->imposta('RA001009', true);
        $quadri->imposta('RA001010', true);
        $rigo = $this->terreno(false, false);
        PropostaRedditi::applicaCaselleManuali($quadri, [$rigo]);
        (new CalcoloTerreni())->calcola([$rigo]);
        $this->assertSame([14 => 180, 15 => 136], $rigo->redditi);
        // senza valori a mano restano quelle proposte
        $rigo = $this->terreno(true, false);
        PropostaRedditi::applicaCaselleManuali($this->quadriPf(), [$rigo]);
        $this->assertTrue($rigo->imuNonDovuta);
    }
}

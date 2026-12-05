<?php

namespace Dichiarativi\Tests;

use Anagrafica\Application\Entities\Soggetto;
use Anagrafica\Application\Enumerations\TipoSoggetto;
use Dichiarativi\Application\Entities\CampoModello;
use Dichiarativi\Application\Entities\Dichiarazione;
use Dichiarativi\Application\Enumerations\FormatoCampo;
use Dichiarativi\Application\Enumerations\ModelloDichiarativo;
use Dichiarativi\Application\Services\Modello730\Corrispondenze730;
use Dichiarativi\Application\Services\QuadriDichiarazione;
use Dichiarativi\Application\Services\TabelleRiferimento\TabelleDichiarativi;
use Telonio\Tests\SuiteTestCase;

/**
 * Corrispondenza tra i campi del modello 730 e quelli del Redditi PF
 * (sorgente corrispondenze-730-2026.csv), nei due sensi.
 */
class Corrispondenze730Test extends SuiteTestCase
{

    /** @var array<string, array<string, CampoModello>> */
    private static array $cataloghi = [];

    private function creaQuadri(ModelloDichiarativo $modello): QuadriDichiarazione
    {
        if (!isset(self::$cataloghi[$modello->value])) {
            self::$cataloghi[$modello->value] = [];
            foreach ((new TabelleDichiarativi())->leggi()['campi'] as $riga) {
                if (($riga['modello'] !== $modello->value) || ($riga['anno'] !== 2026)) {
                    continue;
                }
                $campo = new CampoModello($this->dataMapper);
                $campo->modello = $modello;
                $campo->anno = 2026;
                $campo->codice = $riga['codice'];
                $campo->quadro = $riga['quadro'];
                $campo->descrizione = $riga['descrizione'];
                $campo->formato = $riga['formato'] === null ? null : FormatoCampo::from($riga['formato']);
                self::$cataloghi[$modello->value][$campo->codice] = $campo;
            }
        }
        $soggetto = new Soggetto($this->dataMapper);
        $soggetto->id = 100;
        $soggetto->studio = $this->creaStudio(1);
        $soggetto->tipoSoggetto = TipoSoggetto::personaFisica;
        $soggetto->codiceFiscale = 'RSSMRA80A01H501U';
        $dichiarazione = new Dichiarazione($this->dataMapper);
        $dichiarazione->studio = $soggetto->studio;
        $dichiarazione->soggetto = $soggetto;
        $dichiarazione->modello = $modello;
        $dichiarazione->anno = 2025;
        return new QuadriDichiarazione($dichiarazione, $this->dataMapper, self::$cataloghi[$modello->value]);
    }

    public function testDalRedditiPf(): void
    {
        $redditi = $this->creaQuadri(ModelloDichiarativo::redditiPf);
        // 8 terreni nel PF (un modulo da 22 righi): 6 nel primo modulo del 730, 2 nel secondo
        for ($rigo = 1; $rigo <= 8; $rigo++) {
            $redditi->proponi(sprintf('RA%03d001', $rigo), 100 * $rigo);
            $redditi->proponi(sprintf('RA%03d016', $rigo), 1);
        }
        // lavoro dipendente, riduzione della pressione fiscale, ritenute (C9-C13 dal rigo RC10)
        foreach (['RC001001' => 2, 'RC001002' => 2, 'RC001003' => 8773, 'RC006001' => 265, 'RC010001' => 900, 'RC010002' => 120, 'RC010005' => 30,
            'RC014001' => 2, 'RC014005' => 1, 'RC014006' => 8773, 'RC014008' => 265, 'RC014009' => 1, 'RC014010' => 493,
            // oneri: altre spese su più righi del PF (RP8-RP13) e onlus con deduzione ricevuta e propria
            'RP001002' => 1500, 'RP008001' => 12, 'RP008002' => 200, 'RP009001' => 13, 'RP009002' => 50, 'RP010001' => 16, 'RP010002' => 300, 'RP011001' => 31, 'RP011002' => 40,
            'RP036001' => 100, 'RP036002' => 250, 'RP036004' => 30,
            // redditi diversi: lottizzazione e sublocazione breve con cedolare
            'RL005001' => 5000, 'RL005002' => 1000, 'RL010001' => 2000, 'RL010003' => 1, 'RL010006' => 'IT123',
            // eccedenze: IRPEF, addizionale regionale con il codice della regione
            'RN036002' => 75, 'RV004001' => 8, 'RV004003' => 20] as $codice => $valore) {
            $redditi->proponi($codice, $valore);
        }
        $modello730 = $this->creaQuadri(ModelloDichiarativo::modello730);
        (new Corrispondenze730(2026))->daRedditi($redditi, $modello730);
        $q = fn(string $codice, int $modulo = 1) => $modello730->get($codice, $modulo);
        $this->assertSame(['100', '600', '1', '700', '800'], [$q('QA001001'), $q('QA006001'), $q('QA006011'), $q('QA001001', 2), $q('QA002001', 2)]);
        $this->assertSame(['2', '2', '8773', '265'], [$q('QC001001'), $q('QC001002'), $q('QC001003'), $q('QC005001')]);
        $this->assertSame(['900', '120', '30'], [$q('QC009001'), $q('QC010001'), $q('QC013001')]);
        $this->assertSame(['2', '1', '8773', '265', '1', '493'], [$q('QC014001'), $q('QC014005'), $q('QC014006'), $q('QC014008'), $q('QC014009'), $q('QC014010')]);
        // RP8-RP10 nei righi E8-E10, RP11 nel rigo E8 del secondo modulo
        $this->assertSame(['12', '13', '16', '31'], [$q('QE008001'), $q('QE009001'), $q('QE010001'), $q('QE008001', 2)]);
        $this->assertSame(['350', '30'], [$q('QE036001'), $q('QE036002')]);
        // rigo D4: un rigo per tipo di reddito, il secondo nel modulo successivo
        $this->assertSame(['1', '5000', '1000'], [$q('QD004003'), $q('QD004004'), $q('QD004005')]);
        $this->assertSame(['10', '1', '2000', 'IT123'], [$q('QD004003', 2), $q('QD004002', 2), $q('QD004004', 2), $q('QD004007', 2)]);
        // rigo F3 da righi diversi del PF, nello stesso rigo
        $this->assertSame(['75', '8', '20'], [$q('QF003001'), $q('QF003007'), $q('QF003008')]);
    }

    public function testTotaliDelRedditiPfDaiValoriManuali(): void
    {
        // acconti del rigo F1, altre ritenute del rigo F2 su due moduli, ritenute dei righi D3 e D4 (dilettanti a parte), rigo F11
        $modello730 = $this->creaQuadri(ModelloDichiarativo::modello730);
        foreach (['QF001001' => 400, 'QF001002' => 600, 'QF002001' => 1, 'QF002002' => 120, 'QD003001' => 1, 'QD003002' => 2000, 'QD003003' => 400,
            'QD004003' => 7, 'QD004004' => 3000, 'QD004006' => 90, 'QF011001' => 2, 'QF011002' => 250, 'QF014001' => 15, 'QF014002' => 70] as $codice => $valore) {
            $modello730->imposta($codice, $valore);
        }
        $modello730->imposta('QF002001', 1, 2);
        $modello730->imposta('QF002002', 80, 2);
        $modello730->imposta('QD004003', 1, 2);
        $modello730->imposta('QD004004', 500, 2);
        $modello730->imposta('QD004006', 30, 2);
        $redditi = $this->creaQuadri(ModelloDichiarativo::redditiPf);
        (new \ReflectionMethod(\Dichiarativi\Application\Services\Modello730\Proposta730::class, 'versoTotaliRedditi'))->invoke(null, $modello730, $redditi);
        $r = fn(string $codice) => $redditi->getImporto($codice, 1);
        $this->assertSame([1000, 200, 400, 30, 90, 250, 70], [$r('RN038006'), $r('RN033002'), $r('RL033001'), $r('RL020001'), $r('RL023001'), $r('RN041002'), $r('RX011003')]);
        $this->assertTrue($redditi->isManuale('RN038006', 1));
        // senza valori a mano il PF calcola i suoi totali
        $this->assertNull($redditi->get('LC001008', 1));
    }

    public function testValoriManualiVersoIlRedditiPf(): void
    {
        $modello730 = $this->creaQuadri(ModelloDichiarativo::modello730);
        $modello730->imposta('QE001002', 1800);
        $modello730->imposta('QE008001', 12, 2);
        $modello730->imposta('QE008002', 90, 2);
        $modello730->imposta('QD004003', 1);
        $modello730->imposta('QD004004', 3000);
        $modello730->imposta('QE036001', 400);
        // Campione d'Italia: redditi in euro (rigo L1, codice 6 del quadro D) e in franchi svizzeri (rigo L2)
        $modello730->imposta('QL001001', 6);
        $modello730->imposta('QL001002', 3000);
        $modello730->imposta('QL002001', 4);
        $modello730->imposta('QL002002', 15000);
        $redditi = $this->creaQuadri(ModelloDichiarativo::redditiPf);
        (new Corrispondenze730(2026))->versoRedditi($modello730, $redditi);
        $this->assertSame('1800', $redditi->get('RP001002', 1));
        $this->assertTrue($redditi->isManuale('RP001002', 1));
        // primo rigo E8-E10 del 730 con valori: primo rigo RP8 del PF
        $this->assertSame(['12', '90'], [$redditi->get('RP008001', 1), $redditi->get('RP008002', 1)]);
        // tipo di reddito 1 del rigo D4: rigo RL5
        $this->assertSame('3000', $redditi->get('RL005001', 1));
        $this->assertNull($redditi->get('RL006001', 1));
        // somma di colonne del PF: nella prima
        $this->assertSame('400', $redditi->get('RP036001', 1));
        $this->assertSame(['6', '3000', '15000'], [$redditi->get('RP090001', 1), $redditi->get('RP090002', 1), $redditi->get('RP091002', 1)]);
    }
}

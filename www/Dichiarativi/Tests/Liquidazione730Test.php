<?php

namespace Dichiarativi\Tests;

use Anagrafica\Application\Entities\Soggetto;
use Anagrafica\Application\Enumerations\TipoSoggetto;
use Dichiarativi\Application\Entities\Dichiarazione;
use Dichiarativi\Application\Enumerations\ModelloDichiarativo;
use Dichiarativi\Application\Services\Modello730\Liquidazione730;
use Dichiarativi\Application\Services\QuadriDichiarazione;
use Telonio\Tests\TestResultSet;

/**
 * Prospetto di liquidazione del 730 (730-3) dai risultati del Redditi PF,
 * con le regole della circolare per la liquidazione (Allegato C, par.
 * 19.26): soglia di 12 euro, crediti in compensazione con il quadro I,
 * risultato in busta paga anche con il coniuge.
 */
class Liquidazione730Test extends DichiarativiTestCase
{

    /**
     * @return array{0: Dichiarazione, 1: QuadriDichiarazione, 2: QuadriDichiarazione}
     */
    private function crea(array $redditi, array $valori730 = []): array
    {
        $soggetto = new Soggetto($this->dataMapper);
        $soggetto->id = 200;
        $soggetto->studio = $this->studioPredefinito;
        $soggetto->tipoSoggetto = TipoSoggetto::personaFisica;
        $soggetto->codiceFiscale = 'RSSMRA80A01H501U';
        $dichiarazione = $this->creaDichiarazione();
        $dichiarazione->soggetto = $soggetto;
        $dichiarazione->modello = ModelloDichiarativo::modello730;
        $pf = $this->creaDichiarazione();
        $pf->soggetto = $soggetto;
        $pf->modello = ModelloDichiarativo::redditiPf;
        $quadriPf = new QuadriDichiarazione($pf, $this->dataMapper, $this->getCatalogo(ModelloDichiarativo::redditiPf, 2026));
        foreach ($redditi as $codice => $valore) {
            $quadriPf->proponi($codice, $valore);
        }
        $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper, $this->getCatalogo(ModelloDichiarativo::modello730, 2026));
        foreach ($valori730 as $codice => $valore) {
            $quadri->imposta($codice, $valore);
        }
        // domicilio fiscale non in archivio: senza codici di regione e comune
        $this->testAdapter->impostaSelectCallback(fn() => new TestResultSet([]));
        return [$dichiarazione, $quadriPf, $quadri];
    }

    public function testDebitiECreditiConLaSoglia(): void
    {
        // IRPEF: differenza 900 meno acconti 300 = 600 a debito; regionale 10 a debito (da non versare); comunale 50 a credito
        [$dichiarazione, $redditi, $quadri] = $this->crea(['RN001005' => 30000, 'RN026001' => 5000, 'RN033004' => 4100, 'RN034001' => 900, 'RN038006' => 300,
            'RV002002' => 400, 'RV003003' => 390, 'RV010002' => 100, 'RV011006' => 150, 'RN062001' => 240, 'RN062002' => 360, 'RV017005' => 30, 'RV017006' => 10]);
        (new Liquidazione730($this->dataMapper))->proponi($dichiarazione, $redditi, $quadri);
        $q = fn(string $codice) => $quadri->get($codice, 1);
        $this->assertSame(['30000', '900', '300'], [$q('PL011001'), $q('PL060001'), $q('PL062001')]);
        $this->assertSame(['600', null], [$q('PL091007'), $q('PL091006')]);
        $this->assertSame(['10', null], [$q('PL092006'), $q('PL092007')]);
        $this->assertSame(['50', '50', null], [$q('PL093003'), $q('PL093005'), $q('PL093004')]);
        // acconto IRPEF sul rigo 60 (circolare, par. 19.26.9): 40 e 60 per cento
        $this->assertSame(['360', '540', '20'], [$q('PL094007'), $q('PL095007'), $q('PL097007')]);
        // saldo e primo acconto trattenuti: 600 + 360 + 20 - 50; seconda rata a novembre
        $risultato = Liquidazione730::getRisultato($quadri);
        $this->assertSame([930, 540, 0], [$risultato['trattenuto'], $risultato['secondaRata'], $risultato['rimborsato']]);
        // saldo e primo acconto in rate (rigo F6, colonna 7)
        $this->assertNull(Liquidazione730::getNumeroRate($quadri, $risultato));
        $quadri->imposta('QF006007', 4);
        $this->assertSame(4, Liquidazione730::getNumeroRate($quadri, $risultato));
        $this->assertNull(Liquidazione730::getNumeroRate($quadri, ['trattenuto' => 0, 'versareF24' => 0]));
    }

    public function testCreditoInCompensazioneConIlQuadroI(): void
    {
        // IRPEF a credito 500: 200 in compensazione con l'F24 (rigo I1), 300 rimborsati dal sostituto
        [$dichiarazione, $redditi, $quadri] = $this->crea(['RN034001' => -500], ['QI001001' => 200]);
        (new Liquidazione730($this->dataMapper))->proponi($dichiarazione, $redditi, $quadri);
        $q = fn(string $codice) => $quadri->get($codice, 1);
        $this->assertSame(['500', '200', '300'], [$q('PL091003'), $q('PL091004'), $q('PL091005')]);
        $this->assertSame(['200', '200'], [$q('PL501004'), $q('PL545004')]);
        $this->assertSame(300, Liquidazione730::getRisultato($quadri)['rimborsato']);
        // senza sostituto il credito lo rimborsa l'Agenzia
        $this->assertSame([0, 300], [Liquidazione730::getRisultato($quadri, null, true)['rimborsato'], Liquidazione730::getRisultato($quadri, null, true)['rimborsoAgenzia']]);
    }

    public function testAccontoAddizionaleComunaleOltre12Euro(): void
    {
        // rigo 78 meno rigo 79: 12 euro non sono dovuti (circolare, par. 19.26.11)
        [$dichiarazione, $redditi, $quadri] = $this->crea(['RV017005' => 53, 'RV017006' => 41]);
        (new Liquidazione730($this->dataMapper))->proponi($dichiarazione, $redditi, $quadri);
        $this->assertNull($quadri->get('PL097007', 1));
    }

    public function testSenzaSostitutoCompensazioneInterna(): void
    {
        // differenza 600 e acconti versati 844: credito IRPEF 244, addizionale regionale 108 e primo acconto 240 a debito;
        // 104 con l'F24 per la regionale, primo acconto compensato, secondo a novembre (circolare, par. 18.8)
        [$dichiarazione, $redditi, $quadri] = $this->crea(['RN034001' => 600, 'RN038006' => 844, 'RV002002' => 108]);
        $dichiarazione->senzaSostituto = true;
        (new Liquidazione730($this->dataMapper))->proponi($dichiarazione, $redditi, $quadri);
        $versamenti = Liquidazione730::getVersamentiSenzaSostituto($quadri);
        $this->assertSame([104, 360, 0], [$versamenti['saldoF24'], $versamenti['accontoF24'], $versamenti['rimborsoAgenzia']]);
        $this->assertSame([0, 104, 0, 360], [$versamenti['righi'][231], $versamenti['righi'][232], $versamenti['righi'][234], $versamenti['righi'][244]]);
        $this->assertSame('240', $quadri->get('PL141001', 1));
    }

    public function testTassazioneSeparataFrontalieriEPensionatiEsteri(): void
    {
        // acconto del 20 per cento sulla tassazione separata (rigo 96), imposte dei righi M38 e M54 (righi 323 e 320) con la soglia di 12 euro
        [$dichiarazione, $redditi, $quadri] = $this->crea(['RM021003' => 500, 'RX011001' => 1200, 'RX019001' => 10]);
        (new Liquidazione730($this->dataMapper))->proponi($dichiarazione, $redditi, $quadri);
        $q = fn(string $codice) => $quadri->get($codice, 1);
        $this->assertSame(['500', '1200', null], [$q('PL096007'), $q('PL323004'), $q('PL320004')]);
        $this->assertSame(['1200', '1200'], [$q('PL529006'), $q('PL545006')]);
        $this->assertSame(500, Liquidazione730::getRisultato($quadri)['trattenuto']);
    }

    public function testCreditiDelleImposteSostitutive(): void
    {
        // eccedenza di versamento 100 sui redditi di capitale esteri (rigo 310) e imposta dei frontalieri 40 (rigo 323):
        // in compensazione fino ai debiti delle sostitutive, il resto rimborsato (circolare, par. 19.50.1)
        [$dichiarazione, $redditi, $quadri] = $this->crea(['RX007003' => 100, 'RX011001' => 40]);
        (new Liquidazione730($this->dataMapper))->proponi($dichiarazione, $redditi, $quadri);
        $q = fn(string $codice) => $quadri->get($codice, 1);
        $this->assertSame(['100', '40', '60', '40'], [$q('PL310006'), $q('PL310007'), $q('PL310008'), $q('PL516004')]);
        // con la casella del rigo I2 tutto in compensazione
        [$dichiarazione, $redditi, $quadri] = $this->crea(['RX007003' => 100, 'RX011001' => 40], ['QI002002' => 1]);
        (new Liquidazione730($this->dataMapper))->proponi($dichiarazione, $redditi, $quadri);
        $this->assertSame(['100', null], [$quadri->get('PL310007', 1), $quadri->get('PL310008', 1)]);
    }

    public function testVersamentiConLF24(): void
    {
        // senza sostituto: saldo IRPEF e addizionale regionale (righi 231 e 232), primo acconto a giugno (rigo 234) e secondo a novembre (rigo 244); imposta dei frontalieri sempre con l'F24
        [$dichiarazione, $redditi, $quadri] = $this->crea(['RN034001' => 600, 'RN038006' => 100, 'RV002002' => 108, 'RX011001' => 1300]);
        $dichiarazione->senzaSostituto = true;
        (new Liquidazione730($this->dataMapper))->proponi($dichiarazione, $redditi, $quadri);
        $quadri->imposta('PL092001', '13');
        $voci = (new \ReflectionMethod(\Dichiarativi\Application\Services\Redditi\VersamentiRedditi::class, 'getVoci730'))->invoke(new \Dichiarativi\Application\Services\Redditi\VersamentiRedditi($this->dataMapper),
                $dichiarazione, $quadri, new \SismaFramework\Orm\CustomTypes\SismaDate('2026-06-30'), new \SismaFramework\Orm\CustomTypes\SismaDate('2026-11-30'));
        $importi = [];
        foreach ($voci as [$sezione, $codice, $importo, $anno, $scadenza, $ente]) {
            if ($importo > 0) {
                $importi[] = $codice . '/' . $anno . '/' . $scadenza->format('m') . '/' . ($ente ?? '-') . '=' . (int) $importo;
            }
        }
        $this->assertSame(['4001/2025/06/-=500', '3801/2025/06/13=108', '4033/2026/06/-=240', '4034/2026/11/-=360', '1863/2025/06/-=1300'], $importi);
        // con il sostituto solo le imposte sostitutive
        $dichiarazione->senzaSostituto = false;
        $voci = (new \ReflectionMethod(\Dichiarativi\Application\Services\Redditi\VersamentiRedditi::class, 'getVoci730'))->invoke(new \Dichiarativi\Application\Services\Redditi\VersamentiRedditi($this->dataMapper),
                $dichiarazione, $quadri, new \SismaFramework\Orm\CustomTypes\SismaDate('2026-06-30'), new \SismaFramework\Orm\CustomTypes\SismaDate('2026-11-30'));
        $this->assertSame([1300.0], array_values(array_filter(array_column($voci, 2))));
    }

    public function testCongiunta(): void
    {
        // dichiarante a credito 850, coniuge a debito 650 (esempio della circolare, par. 19.26.1, senza il quadro I): rimborsati 200
        [$quadri, $quadriConiuge] = $this->creaCongiunta(['RN034001' => -1000, 'RV002002' => 100, 'RV010002' => 50], ['RN034001' => 600, 'RV002002' => 30, 'RV010002' => 20]);
        // righi 60 di segno opposto con somma negativa: nessun acconto (par. 19.26.9)
        $this->assertSame([null, null], [$quadriConiuge->get('PL094007', 1), $quadriConiuge->get('PL095007', 1)]);
        $risultato = Liquidazione730::getRisultato($quadri, $quadriConiuge);
        $this->assertSame([0, 200], [$risultato['trattenuto'], $risultato['rimborsato']]);
    }

    public function testCongiuntaAccontoSullaSommaDeiRighi60(): void
    {
        // righi 60 di -200 e 600: acconto sulla somma (400) a carico del coniuge con il rigo positivo
        [$quadri, $quadriConiuge] = $this->creaCongiunta(['RN034001' => -200], ['RN034001' => 600]);
        $this->assertSame([null, null], [$quadri->get('PL094007', 1), $quadri->get('PL095007', 1)]);
        $this->assertSame(['160', '240'], [$quadriConiuge->get('PL094007', 1), $quadriConiuge->get('PL095007', 1)]);
        $risultato = Liquidazione730::getRisultato($quadri, $quadriConiuge);
        // 600 + 160 - 200
        $this->assertSame([560, 240, 0], [$risultato['trattenuto'], $risultato['secondaRata'], $risultato['rimborsato']]);
    }

    public function testCongiuntaSenzaSostitutoConDomiciliDiversi(): void
    {
        // dichiarante: credito IRPEF 30 e regionale 50 (saldo -20); coniuge: regionale 80; F24 complessivo 100 (par. 18.8.1)
        [$quadri, $quadriConiuge] = $this->creaCongiunta(['RN034001' => -30, 'RV002002' => 50], ['RV002002' => 80]);
        $quadri->imposta('PL092001', '10');
        $quadriConiuge->imposta('PL092001', '10');
        $versamenti = Liquidazione730::getVersamentiSenzaSostituto($quadri, $quadriConiuge);
        $this->assertSame([100, 100, 0], [$versamenti['saldoF24'], $versamenti['righi'][232], $versamenti['righi'][241]]);
        // regione del domicilio del coniuge diversa: la sua addizionale nel rigo 241
        $quadriConiuge->imposta('PL092001', '12');
        $versamenti = Liquidazione730::getVersamentiSenzaSostituto($quadri, $quadriConiuge);
        $this->assertSame([100, 20, 80], [$versamenti['saldoF24'], $versamenti['righi'][232], $versamenti['righi'][241]]);
        $this->assertSame(100, Liquidazione730::getRisultato($quadri, $quadriConiuge, true)['versareF24']);
    }

    /**
     * @return array{0: QuadriDichiarazione, 1: QuadriDichiarazione}
     */
    private function creaCongiunta(array $redditi, array $redditiConiuge): array
    {
        [$dichiarazione, $pf, $quadri] = $this->crea($redditi);
        (new Liquidazione730($this->dataMapper))->proponi($dichiarazione, $pf, $quadri);
        [$coniuge, $pfConiuge, $quadriConiuge] = $this->crea($redditiConiuge);
        (new Liquidazione730($this->dataMapper))->proponi($coniuge, $pfConiuge, $quadriConiuge);
        Liquidazione730::proponiAcconti($quadri, $quadriConiuge);
        Liquidazione730::proponiAcconti($quadriConiuge, $quadri);
        return [$quadri, $quadriConiuge];
    }
}

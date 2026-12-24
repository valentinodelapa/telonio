<?php

namespace Oneri\Tests;

use Oneri\Application\Enumerations\MetodoPagamento;
use Oneri\Application\Services\RiepilogoOneri;

class RiepilogoOneriTest extends OneriTestCase
{

    public function testSommaLeSpesePerTipoApplicandoLaQuotaACarico(): void
    {
        $sanitarie = $this->creaTipo(1, 'RP001002');
        $riepilogo = new RiepilogoOneri($this->dataMapper);
        $voci = $riepilogo->calcolaVoci([$this->creaSpesa($sanitarie, 300.40), $this->creaSpesa($sanitarie, 199.80, percentuale: 50.0)]);
        $this->assertCount(1, $voci);
        $this->assertSame(400, $voci[0]->importo);
        $this->assertSame('RP001002', $voci[0]->getCampo());
        $this->assertSame([], $riepilogo->getAvvisi());
    }

    public function testEscludeLeSpeseInContantiSalvoLeEsenti(): void
    {
        $sanitarie = $this->creaTipo(1, 'RP001002');
        $colf = $this->creaTipo(58, 'RP023001', null, false);
        $farmaci = $this->creaSpesa($sanitarie, 50.0, metodo: MetodoPagamento::contanti);
        $farmaci->esenteTracciabilita = true;
        $riepilogo = new RiepilogoOneri($this->dataMapper);
        $voci = $riepilogo->calcolaVoci([$this->creaSpesa($sanitarie, 80.0, metodo: MetodoPagamento::contanti), $farmaci, $this->creaSpesa($colf, 900.0, metodo: MetodoPagamento::contanti)]);
        $this->assertSame([1 => 50, 58 => 900], RiepilogoOneri::totalePerTipo($voci));
        $this->assertCount(1, $riepilogo->getAvvisi());
        $this->assertStringContainsString('contanti', $riepilogo->getAvvisi()[0]);
    }

    public function testUnRigoPerFamiliareEntroIlLimite(): void
    {
        $sport = $this->creaTipo(18, 'RP008002', 16, true, 210.0);
        $primo = $this->creaSoggettoFisico(101, $this->studioPredefinito, 'RSSLCU12A01H501X', 'ROSSI', 'LUCA');
        $secondo = $this->creaSoggettoFisico(102, $this->studioPredefinito, 'RSSANN14A41H501Y', 'ROSSI', 'ANNA');
        $riepilogo = new RiepilogoOneri($this->dataMapper);
        $voci = $riepilogo->calcolaVoci([$this->creaSpesa($sport, 150.0, $primo), $this->creaSpesa($sport, 120.0, $primo), $this->creaSpesa($sport, 180.0, $secondo)]);
        $this->assertSame([210, 180], array_map(fn($voce) => $voce->importo, $voci));
        $this->assertSame(101, $voci[0]->familiare->id);
        $this->assertSame(16, $voci[0]->getCodice());
        $this->assertSame('RP008001', $voci[0]->getCampoCodice());
        $this->assertStringContainsString('limite di 210', $riepilogo->getAvvisi()[0]);
    }

    public function testAssegnoAlConiugeConIlCodiceFiscale(): void
    {
        $assegno = $this->creaTipo(57, 'RP022002', null, false);
        $spesa = $this->creaSpesa($assegno, 6000.0);
        $spesa->codiceFiscaleFornitore = 'BNCLRA82A41F205Z';
        $voci = (new RiepilogoOneri($this->dataMapper))->calcolaVoci([$spesa]);
        $this->assertSame('BNCLRA82A41F205Z', $voci[0]->codiceFiscale);
        $this->assertSame(6000, $voci[0]->importo);
    }

    public function testLeSpeseDaCompletareRestanoFuoriDaiTotali(): void
    {
        $sanitarie = $this->creaTipo(1, 'RP001002');
        $caricata = $this->creaSpesa($sanitarie, 0.0);
        $caricata->daCompletare = true;
        $riepilogo = new RiepilogoOneri($this->dataMapper);
        $voci = $riepilogo->calcolaVoci([$this->creaSpesa($sanitarie, 100.0), $caricata]);
        $this->assertSame([1 => 100], RiepilogoOneri::totalePerTipo($voci));
        $this->assertSame(['1 documenti caricati sono ancora da completare: non sono compresi nei totali.'], $riepilogo->getAvvisi());
    }
}

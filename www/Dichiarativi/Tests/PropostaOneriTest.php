<?php

namespace Dichiarativi\Tests;

use Dichiarativi\Application\Entities\Dichiarazione;
use Dichiarativi\Application\Enumerations\ModelloDichiarativo;
use Dichiarativi\Application\Services\QuadriDichiarazione;
use Dichiarativi\Application\Services\Redditi\CertificazioniLavoro;
use Dichiarativi\Application\Services\Redditi\PropostaOneri;
use Oneri\Application\Entities\TipoSpesa;
use Oneri\Application\Services\VoceOnere;

class PropostaOneriTest extends DichiarativiTestCase
{

    private function creaQuadriRedditi(): QuadriDichiarazione
    {
        $dichiarazione = new Dichiarazione($this->dataMapper);
        $dichiarazione->studio = $this->studioPredefinito;
        $dichiarazione->soggetto = $this->creaSoggettoFisico(100, $this->studioPredefinito, 'RSSMRA80A01H501U', 'ROSSI', 'MARIO');
        $dichiarazione->modello = ModelloDichiarativo::redditiPf;
        $dichiarazione->anno = 2025;
        return new QuadriDichiarazione($dichiarazione, $this->dataMapper, $this->getCatalogo(ModelloDichiarativo::redditiPf, 2026));
    }

    private function voce(string $campo, ?int $codice, int $importo, ?string $codiceFiscale = null): VoceOnere
    {
        $tipo = new TipoSpesa($this->dataMapper);
        $tipo->id = crc32($campo . $codice) % 1000;
        $tipo->campo = $campo;
        $tipo->codice = $codice;
        return new VoceOnere($tipo, $importo, null, $codiceFiscale);
    }

    public function testCampiSingoliERighiConCodice(): void
    {
        $quadri = $this->creaQuadriRedditi();
        $proposta = (new PropostaOneri($this->dataMapper))->impostaVoci([
            $this->voce('RP001002', null, 900), $this->voce('RP001002', null, 100), $this->voce('RP023001', null, 1200),
            $this->voce('RP007002', 7, 2500), $this->voce('RP008002', 12, 800), $this->voce('RP008002', 16, 210),
            $this->voce('RP022002', null, 6000, 'BNCLRA82A41F205Z'), $this->voce('RP026002', 6, 300),
        ]);
        $this->assertSame(1, $proposta->getModuliNecessari());
        $proposta->proponiRighi($quadri);
        $this->assertSame(1000, $quadri->getImporto('RP001002', 1));
        $this->assertSame(1200, $quadri->getImporto('RP023001', 1));
        $this->assertSame(7, $quadri->getImporto('RP007001', 1));
        $this->assertSame(2500, $quadri->getImporto('RP007002', 1));
        $this->assertSame([12, 800, 16, 210], [$quadri->getImporto('RP008001', 1), $quadri->getImporto('RP008002', 1), $quadri->getImporto('RP009001', 1), $quadri->getImporto('RP009002', 1)]);
        $this->assertSame('BNCLRA82A41F205Z', $quadri->get('RP022001', 1));
        $this->assertSame(6000, $quadri->getImporto('RP022002', 1));
        $this->assertSame([6, 300], [$quadri->getImporto('RP026001', 1), $quadri->getImporto('RP026002', 1)]);
    }

    public function testPrevidenzaComplementareSommataAiContributiDelleCertificazioni(): void
    {
        $quadri = $this->creaQuadriRedditi();
        $proposta = (new PropostaOneri($this->dataMapper))->impostaVoci([$this->voce('RP027002', null, 1000), $this->voce('RP027002', null, 500), $this->voce('RP030002', null, 300)]);
        $proposta->proponiRighi($quadri);
        $this->assertNull($quadri->get('RP027002', 1));
        $this->assertSame([27 => 1500, 30 => 300], $proposta->getPrevidenzaDiretta());

        $quadri->avviaProposta('RP');
        (new CertificazioniLavoro())->aggiungiPrevidenzaDiretta($proposta->getPrevidenzaDiretta())->proponi($quadri, 2025);
        $this->assertSame(1500, $quadri->getImporto('RP027002', 1));
        $this->assertSame(300, $quadri->getImporto('RP030002', 1));
    }

    public function testRighiOccupatiAManoEModuliSuccessivi(): void
    {
        $quadri = $this->creaQuadriRedditi();
        $quadri->imposta('RP008001', 13);
        $quadri->imposta('RP008002', 2000);
        $voci = array_map(fn(int $codice) => $this->voce('RP008002', $codice, 100 + $codice), [12, 14, 15, 16, 17, 18]);
        $voci[] = $this->voce('RP026002', 6, 300);
        $voci[] = $this->voce('RP026002', 13, 200);
        $proposta = (new PropostaOneri($this->dataMapper))->impostaVoci($voci);
        $this->assertSame(2, $proposta->getModuliNecessari());
        $proposta->proponiRighi($quadri);
        $this->assertSame(2000, $quadri->getImporto('RP008002', 1));
        $this->assertSame(12, $quadri->getImporto('RP009001', 1));
        $this->assertSame(17, $quadri->getImporto('RP013001', 1));
        $this->assertSame(18, $quadri->getImporto('RP008001', 2));
        $this->assertSame(13, $quadri->getImporto('RP026001', 2));
    }
}

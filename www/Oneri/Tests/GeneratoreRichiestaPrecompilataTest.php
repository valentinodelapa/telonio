<?php

namespace Oneri\Tests;

use Anagrafica\Application\Entities\DocumentoIdentita;
use Anagrafica\Application\Enumerations\TipoDocumento;
use Deleghe\Application\Entities\Intermediario;
use Oneri\Application\Entities\ContribuenteRichiesta;
use Oneri\Application\Entities\DelegaPrecompilata;
use Oneri\Application\Entities\RichiestaPrecompilata;
use Oneri\Application\Enumerations\StatoRichiesta;
use Oneri\Application\Enumerations\TipoFirmaDelega;
use Oneri\Application\Services\Telematico\GeneratoreRichiestaPrecompilata;
use SismaFramework\Orm\CustomTypes\SismaDate;

class GeneratoreRichiestaPrecompilataTest extends OneriTestCase
{

    private const IMPRONTA = '9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08';

    private function creaRichiesta(): RichiestaPrecompilata
    {
        $intermediario = new Intermediario($this->dataMapper);
        $intermediario->id = 1;
        $intermediario->studio = $this->studioPredefinito;
        $intermediario->soggetto = $this->creaSoggettoFisico(900, $this->studioPredefinito, 'BNCGNN70A01F205K', 'BIANCHI', 'GIOVANNI');
        $intermediario->email = 'studio@example.it';
        $richiesta = new RichiestaPrecompilata($this->dataMapper);
        $richiesta->id = 5;
        $richiesta->studio = $this->studioPredefinito;
        $richiesta->anno = 2025;
        $richiesta->richiedente = $intermediario;
        return $richiesta;
    }

    private function creaContribuente(int $id, TipoFirmaDelega $firma = TipoFirmaDelega::autografa, bool $assenza = false): ContribuenteRichiesta
    {
        $soggetto = $id === 100 ? $this->contribuente : $this->creaSoggettoFisico($id, $this->studioPredefinito, sprintf('VRDGPP70A01F%03dX', $id % 1000), 'VERDI', 'GIUSEPPE');
        $documento = new DocumentoIdentita($this->dataMapper);
        $documento->soggetto = $soggetto;
        $documento->tipoDocumento = TipoDocumento::cartaIdentita;
        $documento->numero = 'CA12345AB';
        $delega = new DelegaPrecompilata($this->dataMapper);
        $delega->soggetto = $soggetto;
        $delega->numero = 'D' . $id;
        $delega->dataConferimento = new SismaDate('2026-03-15');
        $delega->tipoFirma = $firma;
        $delega->documentoIdentita = $documento;
        $delega->impronta = self::IMPRONTA;
        $contribuente = new ContribuenteRichiesta($this->dataMapper);
        $contribuente->soggetto = $soggetto;
        $contribuente->delegaPrecompilata = $delega;
        $contribuente->redditoComplessivo = $assenza ? null : 28450;
        $contribuente->rigoDifferenza = $assenza ? null : 1320;
        $contribuente->assenzaDichiarazione = $assenza;
        return $contribuente;
    }

    public function testRecordATracciatoEContribuenti(): void
    {
        $richiesta = $this->creaRichiesta();
        $generatore = new GeneratoreRichiestaPrecompilata();
        $contribuenti = [$this->creaContribuente(100), $this->creaContribuente(101, assenza: true), $this->creaContribuente(102, TipoFirmaDelega::digitale)];
        $this->assertSame([], $generatore->getErrori($richiesta, $contribuenti));
        $record = str_split($generatore->genera($richiesta, $contribuenti), 1900);
        $this->assertCount(4, $record);
        foreach ($record as $riga) {
            $this->assertSame(1900, strlen($riga));
            $this->assertSame("A\r\n", substr($riga, -3));
        }
        $this->assertSame('CRP26', substr($record[0], 15, 5));
        $this->assertSame('01BNCGNN70A01F205K', substr($record[0], 20, 18));
        $this->assertSame('BNCGNN70A01F205K00000001', substr($record[1], 1, 24));
        $this->assertSame('2BIANCHI                 GIOVANNI', rtrim(substr($record[1], 90, 45)));
        $this->assertSame('00031', substr($record[1], 280, 5));
        $c = substr($record[2], 89, 1800);
        $this->assertStringStartsWith('PR001001RSSMRA80A01H501U', $c);
        $this->assertStringContainsString('PR001002           28450', $c);
        $this->assertStringContainsString('PR001005        15032026', $c);
        $this->assertStringContainsString('PR001009' . strtoupper(substr(self::IMPRONTA, 0, 16)) . 'PR001009+' . strtoupper(substr(self::IMPRONTA, 16, 15)), $c);
        $this->assertStringContainsString('PR001009+' . strtoupper(substr(self::IMPRONTA, 61, 3)) . '            PR001010               1', $c);
        $this->assertStringContainsString('PR002008               1', $c);
        $this->assertStringNotContainsString('PR002002', $c);
        $this->assertStringContainsString('PR003010               3', $c);
        $this->assertStringNotContainsString('PR003004', $c);
        $this->assertSame('Z', $record[3][0]);
        $this->assertSame('000000001000000001', substr($record[3], 15, 18));
    }

    public function testModuliERecordAggiuntivi(): void
    {
        $contribuenti = array_map(fn(int $id) => $this->creaContribuente($id), range(100, 111));
        $record = str_split((new GeneratoreRichiestaPrecompilata())->genera($this->creaRichiesta(), $contribuenti), 1900);
        $recordC = array_values(array_filter($record, fn(string $riga) => $riga[0] === 'C'));
        $this->assertSame(['00000001', '00000001', '00000002'], array_map(fn(string $riga) => substr($riga, 17, 8), $recordC));
        $this->assertSame('000000003', substr(end($record), 24, 9));
    }

    public function testErrori(): void
    {
        $contribuente = $this->creaContribuente(100);
        $contribuente->delegaPrecompilata->impronta = null;
        $contribuente->redditoComplessivo = null;
        $errori = (new GeneratoreRichiestaPrecompilata())->getErrori($this->creaRichiesta(), [$contribuente]);
        $this->assertCount(2, $errori);
    }

    public function testFileDiAnnullamentoConIlProtocolloDellaRichiesta(): void
    {
        $richiesta = $this->creaRichiesta();
        $richiesta->stato = StatoRichiesta::inviata;
        $generatore = new GeneratoreRichiestaPrecompilata();
        $richiesta->protocollo = RichiestaPrecompilata::normalizzaProtocollo('26042012345678901');
        $this->assertNotSame([], $generatore->getErroriAnnullamento($richiesta));

        $richiesta->protocollo = RichiestaPrecompilata::normalizzaProtocollo('26042012345678901 - 000123');
        $this->assertSame('26042012345678901-000123', $richiesta->protocollo);
        $this->assertSame([], $generatore->getErroriAnnullamento($richiesta));
        $record = str_split($generatore->generaAnnullamento($richiesta), 1900);
        $this->assertSame(['A', 'B', 'Z'], array_map(fn(string $riga) => $riga[0], $record));
        $this->assertSame('26042012345678901000123', substr($record[1], 257, 23));
        $this->assertSame('00001', substr($record[1], 280, 5));
        $this->assertSame('000000001000000000', substr($record[2], 15, 18));
        $this->assertSame('CRP26_BNCGNN70A01F205K_5_annullamento.txt', $generatore->getNomeFileAnnullamento($richiesta));
    }

    public function testProtocolloNonValido(): void
    {
        $this->assertNull(RichiestaPrecompilata::normalizzaProtocollo('123'));
    }
}

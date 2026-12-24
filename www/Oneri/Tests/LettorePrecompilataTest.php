<?php

namespace Oneri\Tests;

use Oneri\Application\Services\Precompilata\LettorePrecompilata;
use PHPUnit\Framework\TestCase;

class LettorePrecompilataTest extends TestCase
{

    private const FILE = __DIR__ . '/Fixtures/precompilata-p73.xml';
    private const FILE_FIRMATO = __DIR__ . '/Fixtures/precompilata-p73.xml.p7m';

    public function testLeggeIlQuadroEDiOgniContribuente(): void
    {
        $documenti = (new LettorePrecompilata())->leggi((string) file_get_contents(self::FILE));
        $this->assertCount(2, $documenti);
        [$rossi, $verdi] = $documenti;
        $this->assertSame('RSSMRA80A01H501U', $rossi['codiceFiscale']);
        $this->assertSame(2025, $rossi['anno']);
        $this->assertTrue($rossi['documento']);
        $importi = array_map(fn(array $voce) => $voce['campo'] . ($voce['codice'] === null ? '' : '/' . $voce['codice']) . '=' . $voce['importo'], $rossi['voci']);
        $this->assertSame(['RP001002=1250', 'RP027002=1200', 'RP007002/7=1800', 'RP008002/12=600', 'RP008002/40=250', 'RP026002/6=350', 'RP008002/12=400'], $importi);
        $this->assertSame('VRDGPP70A01F205X', $verdi['codiceFiscale']);
        $this->assertFalse($verdi['documento']);
        $this->assertSame('3', $verdi['stato']);
    }

    public function testArchivioZip(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'zip');
        $archivio = new \ZipArchive();
        $archivio->open($file, \ZipArchive::OVERWRITE);
        $archivio->addFromString('fornitura.xml', (string) file_get_contents(self::FILE));
        $archivio->close();
        $documenti = (new LettorePrecompilata())->leggi((string) file_get_contents($file));
        unlink($file);
        $this->assertCount(2, $documenti);
    }

    public function testFileFirmatoInDerEInBase64(): void
    {
        $firmato = (string) file_get_contents(self::FILE_FIRMATO);
        $lettore = new LettorePrecompilata();
        $this->assertSame('RSSMRA80A01H501U', $lettore->leggi($firmato)[0]['codiceFiscale']);
        $this->assertCount(2, $lettore->leggi(chunk_split(base64_encode($firmato), 76)));
    }

    public function testFileFirmatoNellArchivioZip(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'zip');
        $archivio = new \ZipArchive();
        $archivio->open($file, \ZipArchive::OVERWRITE);
        $archivio->addFromString('fornitura.xml.p7m', (string) file_get_contents(self::FILE_FIRMATO));
        $archivio->addFromString('leggimi.txt', 'non letto');
        $archivio->close();
        $documenti = (new LettorePrecompilata())->leggi((string) file_get_contents($file));
        unlink($file);
        $this->assertCount(2, $documenti);
    }

    public function testFileFirmatoDanneggiato(): void
    {
        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage('.p7m');
        (new LettorePrecompilata())->leggi(substr((string) file_get_contents(self::FILE_FIRMATO), 0, 300));
    }

    public function testFileNonRiconosciuto(): void
    {
        $this->expectException(\UnexpectedValueException::class);
        (new LettorePrecompilata())->leggi('<Fornitura><Intestazione><CodiceFornitura>XYZ</CodiceFornitura></Intestazione></Fornitura>');
    }
}

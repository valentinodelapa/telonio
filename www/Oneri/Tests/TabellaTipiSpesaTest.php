<?php

namespace Oneri\Tests;

use Oneri\Application\Services\TabelleRiferimento\TabellaTipiSpesa;
use PHPUnit\Framework\TestCase;

class TabellaTipiSpesaTest extends TestCase
{

    public function testSorgenteUfficiale(): void
    {
        $righe = (new TabellaTipiSpesa())->leggi();
        $this->assertCount(72, $righe);
        $codiciRighiDaE8 = array_column(array_filter($righe, fn(array $riga) => $riga['campo'] === 'RP008002'), 'codice');
        $this->assertContains(12, $codiciRighiDaE8);
        $this->assertContains(76, $codiciRighiDaE8);
        $this->assertNotContains(20, $codiciRighiDaE8);
        $istruzione = iterator_to_array((new TabellaTipiSpesa())->istruzioni($righe))[0];
        $this->assertStringStartsWith('INSERT INTO `tipo_spesa`', $istruzione);
    }

    public function testRigheNonValide(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'tipi');
        file_put_contents($file, implode(';', TabellaTipiSpesa::COLONNE) . "\n1;RX001002;;E1;Spese;2025;;1;;art. 15\n");
        try {
            $this->expectException(\UnexpectedValueException::class);
            $this->expectExceptionMessage('riga 2');
            (new TabellaTipiSpesa($file))->leggi();
        } finally {
            unlink($file);
        }
    }
}

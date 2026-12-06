<?php

namespace Dichiarativi\Tests;

use Dichiarativi\Application\Services\Frontespizio;
use PHPUnit\Framework\TestCase;

/**
 * Frontespizio stampato: telefono diviso nelle caselle del prefisso e del
 * numero, caselle di giorno, mese e anno di nascita una dopo l'altra senza
 * sovrapporsi.
 */
class TelefonoEDataStampaTest extends TestCase
{

    public function testDivisioneDelTelefono(): void
    {
        $this->assertSame(['010', '2468135'], Frontespizio::dividiTelefono('010 2468135', false));
        $this->assertSame(['0444', '321654'], Frontespizio::dividiTelefono('0444/321654', false));
        $this->assertSame(['02', '7654321'], Frontespizio::dividiTelefono('+39 02-765.4321', false));
        $this->assertSame(['06', '5551234'], Frontespizio::dividiTelefono('(06) 5551234', false));
        // fisso senza separatori: il prefisso non si può riconoscere, tutto nel numero
        $this->assertSame(['', '065551234'], Frontespizio::dividiTelefono('065551234', false));
        // cellulare senza separatori: le prime tre cifre
        $this->assertSame(['339', '1234567'], Frontespizio::dividiTelefono('+393391234567', true));
        $this->assertNull(Frontespizio::dividiTelefono('12 34', false));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function modelli(): array
    {
        $modelli = [];
        foreach (glob(__DIR__ . '/../Application/Assets/modelli/*.csv') as $file) {
            $modelli[basename($file, '.csv')] = [$file];
        }
        return $modelli;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('modelli')]
    public function testCaselleDellaDataEDelTelefono(string $file): void
    {
        $posizioni = [];
        $righe = array_map(fn(string $riga) => str_getcsv($riga, ';', '"', ''), file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
        foreach (array_slice($righe, 1) as $riga) {
            $posizioni[$riga[0] . '/' . $riga[1] . '/' . $riga[2]] = ['x' => (float) $riga[3], 'larghezza' => (float) $riga[5]];
        }
        $coppie = [['#nascitaGiorno', '#nascitaMese'], ['#nascitaMese', '#nascitaAnno'], ['#nascitaRappresentanteGiorno', '#nascitaRappresentanteMese'],
            ['#nascitaRappresentanteMese', '#nascitaRappresentanteAnno'], ['#telefonoPrefisso', '#telefonoNumero'], ['#telefonoFissoPrefisso', '#telefonoFissoNumero']];
        $verificate = 0;
        foreach ($posizioni as $chiave => $prima) {
            [$codice, $fascicolo, $pagina] = explode('/', $chiave);
            foreach ($coppie as [$sinistra, $destra]) {
                $dopo = $posizioni[$destra . '/' . $fascicolo . '/' . $pagina] ?? null;
                if (($codice !== $sinistra) || ($dopo === null)) {
                    continue;
                }
                // la casella successiva comincia dove finisce la precedente (al più 1,5 punti di distanza) e non la copre
                $this->assertEqualsWithDelta($prima['x'] + $prima['larghezza'], $dopo['x'], 1.5, basename($file) . ': ' . $sinistra . ' e ' . $destra . ' a pagina ' . $pagina);
                $verificate++;
            }
        }
        $this->assertGreaterThan(0, $verificate, basename($file) . ': nessuna casella della data o del telefono');
    }
}

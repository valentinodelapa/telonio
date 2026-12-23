<?php

namespace Oneri\Application\Services\Telematico;

use Deleghe\Application\Services\Telematico\RecordF24;

final class ElementoNonPosizionale
{

    private const LUNGHEZZA_VALORE = 16;
    private const LUNGHEZZA_CONTINUAZIONE = 15;

    public static function alfanumerico(string $codice, string $valore): array
    {
        $testo = RecordF24::ascii($valore);
        $elementi = [self::elemento($codice, str_pad(substr($testo, 0, self::LUNGHEZZA_VALORE), self::LUNGHEZZA_VALORE))];
        foreach (str_split(substr($testo, self::LUNGHEZZA_VALORE), self::LUNGHEZZA_CONTINUAZIONE) as $parte) {
            if ($parte !== '') {
                $elementi[] = self::elemento($codice, str_pad('+' . $parte, self::LUNGHEZZA_VALORE));
            }
        }
        return $elementi;
    }

    public static function numerico(string $codice, int $valore): array
    {
        return [self::elemento($codice, str_pad((string) $valore, self::LUNGHEZZA_VALORE, ' ', STR_PAD_LEFT))];
    }

    public static function data(string $codice, \DateTimeInterface $data): array
    {
        return [self::elemento($codice, str_pad($data->format('dmY'), self::LUNGHEZZA_VALORE, ' ', STR_PAD_LEFT))];
    }

    private static function elemento(string $codice, string $valore): string
    {
        return $codice . $valore;
    }
}

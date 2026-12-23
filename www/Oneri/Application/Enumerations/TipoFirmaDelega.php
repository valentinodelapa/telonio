<?php

namespace Oneri\Application\Enumerations;

enum TipoFirmaDelega: string
{

    case autografa = '1';
    case elettronica = '2';
    case digitale = '3';

    public function getLabel(): string
    {
        return match ($this) {
            self::autografa => 'Firma autografa',
            self::elettronica => 'Firma elettronica',
            self::digitale => 'Delega digitale',
        };
    }

    public function isDigitale(): bool
    {
        return $this === self::digitale;
    }
}

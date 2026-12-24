<?php

namespace Oneri\Application\Enumerations;

enum StatoRichiesta: string
{

    case bozza = 'B';
    case inviata = 'I';
    case annullata = 'A';

    public function getLabel(): string
    {
        return match ($this) {
            self::bozza => 'Bozza',
            self::inviata => 'Inviata',
            self::annullata => 'Annullata',
        };
    }

    public function getClasseBadge(): string
    {
        return match ($this) {
            self::bozza => 'text-bg-secondary',
            self::inviata => 'text-bg-success',
            self::annullata => 'text-bg-danger',
        };
    }
}

<?php

namespace Oneri\Application\Enumerations;

enum OrigineSpesa: string
{

    case manuale = 'M';
    case precompilata = 'P';

    public function getLabel(): string
    {
        return match ($this) {
            self::manuale => 'Inserita dallo studio',
            self::precompilata => 'Dalla dichiarazione precompilata',
        };
    }

    public function getClasseBadge(): string
    {
        return match ($this) {
            self::manuale => 'text-bg-light',
            self::precompilata => 'text-bg-info',
        };
    }
}

<?php

namespace Oneri\Application\Enumerations;

enum TipoRichiedente: string
{

    case caf = '1';
    case intermediario = '2';

    public function getLabel(): string
    {
        return match ($this) {
            self::caf => 'CAF',
            self::intermediario => 'Intermediario',
        };
    }
}

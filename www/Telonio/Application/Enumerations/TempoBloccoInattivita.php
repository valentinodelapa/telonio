<?php

namespace Telonio\Application\Enumerations;

/**
 * Minuti di inattività dopo i quali la sessione dell'utente si blocca e
 * chiede di nuovo la password (impostazione del profilo).
 */
enum TempoBloccoInattivita: int
{

    case disattivato = 0;
    case cinqueMinuti = 5;
    case dieciMinuti = 10;
    case quindiciMinuti = 15;
    case trentaMinuti = 30;
    case unOra = 60;

    public function getLabel(): string
    {
        return match ($this) {
            self::disattivato => 'Mai (solo a mano)',
            self::cinqueMinuti => 'Dopo 5 minuti',
            self::dieciMinuti => 'Dopo 10 minuti',
            self::quindiciMinuti => 'Dopo 15 minuti',
            self::trentaMinuti => 'Dopo 30 minuti',
            self::unOra => 'Dopo un\'ora',
        };
    }

    public function getSecondi(): int
    {
        return $this->value * 60;
    }

    public function isAttivo(): bool
    {
        return $this !== self::disattivato;
    }
}

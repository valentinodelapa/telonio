<?php

namespace Oneri\Application\Enumerations;

enum StatoDocumento: string
{

    case daRichiedere = 'D';
    case richiesto = 'R';
    case consegnato = 'C';
    case nonDisponibile = 'N';

    public function getLabel(): string
    {
        return match ($this) {
            self::daRichiedere => 'Da richiedere',
            self::richiesto => 'Richiesto al cliente',
            self::consegnato => 'Consegnato',
            self::nonDisponibile => 'Non disponibile',
        };
    }

    public function isAperto(): bool
    {
        return in_array($this, [self::daRichiedere, self::richiesto], true);
    }

    public function getClasseBadge(): string
    {
        return match ($this) {
            self::daRichiedere => 'text-bg-secondary',
            self::richiesto => 'text-bg-warning',
            self::consegnato => 'text-bg-success',
            self::nonDisponibile => 'text-bg-light',
        };
    }
}

<?php

namespace Oneri\Application\Enumerations;

enum MetodoPagamento: string
{

    case tracciabile = 'T';
    case contanti = 'C';

    public function getLabel(): string
    {
        return match ($this) {
            self::tracciabile => 'Pagamento tracciabile (bonifico, carta, assegno, PagoPA)',
            self::contanti => 'Contanti',
        };
    }
}

<?php

namespace Oneri\Application\Services;

use Anagrafica\Application\Entities\Soggetto;
use Oneri\Application\Entities\TipoSpesa;

final class VoceOnere
{

    public function __construct(
            public readonly TipoSpesa $tipoSpesa,
            public readonly int $importo,
            public readonly ?Soggetto $familiare = null,
            public readonly ?string $codiceFiscale = null,
    )
    {

    }

    public function getCampo(): string
    {
        return $this->tipoSpesa->campo;
    }

    public function getCodice(): ?int
    {
        return $this->tipoSpesa->codice;
    }

    public function getCampoCodice(): string
    {
        return substr($this->tipoSpesa->campo, 0, 5) . '001';
    }
}

<?php

namespace Oneri\Application\Interfaces;

final class DatiDichiarazionePrecedente
{

    public function __construct(
            public readonly int $redditoComplessivo,
            public readonly int $rigoDifferenza,
            public readonly string $origine,
    )
    {

    }
}

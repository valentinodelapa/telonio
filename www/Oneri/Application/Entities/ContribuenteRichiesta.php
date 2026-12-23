<?php

namespace Oneri\Application\Entities;

use Anagrafica\Application\Entities\Soggetto;
use SismaFramework\Orm\BaseClasses\BaseEntity;

class ContribuenteRichiesta extends BaseEntity
{

    protected int $id;
    protected RichiestaPrecompilata $richiestaPrecompilata;
    protected Soggetto $soggetto;
    protected DelegaPrecompilata $delegaPrecompilata;
    protected ?int $redditoComplessivo = null;
    protected ?int $rigoDifferenza = null;
    protected bool $assenzaDichiarazione = false;

    #[\Override]
    protected function setEncryptedProperties(): void
    {

    }

    #[\Override]
    protected function setPropertyDefaultValue(): void
    {

    }
}

<?php

namespace Oneri\Application\Entities;

use SismaFramework\Orm\BaseClasses\BaseEntity;

class VocePrecompilata extends BaseEntity
{

    protected int $id;
    protected Precompilata $precompilata;
    protected TipoSpesa $tipoSpesa;
    protected float $importo;
    protected ?string $codiceFiscale = null;

    #[\Override]
    protected function setEncryptedProperties(): void
    {

    }

    #[\Override]
    protected function setPropertyDefaultValue(): void
    {

    }
}

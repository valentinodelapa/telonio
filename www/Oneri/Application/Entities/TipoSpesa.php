<?php

namespace Oneri\Application\Entities;

use SismaFramework\Orm\ExtendedClasses\ReferencedEntity;

class TipoSpesa extends ReferencedEntity
{

    protected int $id;
    protected string $campo;
    protected ?int $codice = null;
    protected string $rigo730;
    protected string $descrizione;
    protected int $annoDal;
    protected ?int $annoAl = null;
    protected bool $tracciabile;
    protected ?float $limiteRigo = null;
    protected string $norma;

    #[\Override]
    protected function setEncryptedProperties(): void
    {

    }

    #[\Override]
    protected function setPropertyDefaultValue(): void
    {

    }

    public function getEtichetta(): string
    {
        return $this->rigo730 . ($this->codice === null ? '' : ' cod. ' . $this->codice) . ' - ' . $this->descrizione;
    }

    public function isValidoNellAnno(int $anno): bool
    {
        return ($this->annoDal <= $anno) && (($this->annoAl === null) || ($this->annoAl >= $anno));
    }

    public function haCodice(): bool
    {
        return $this->codice !== null;
    }
}

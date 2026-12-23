<?php

namespace Oneri\Application\Entities;

use SismaFramework\Orm\ExtendedClasses\ReferencedEntity;
use SismaFramework\Orm\HelperClasses\DataMapper;

class FileAllegato extends ReferencedEntity
{

    protected int $id;
    protected string $contenuto;

    #[\Override]
    protected function setEncryptedProperties(): void
    {

    }

    #[\Override]
    protected function setPropertyDefaultValue(): void
    {

    }

    public static function daContenuto(string $contenuto, DataMapper $dataMapper): self
    {
        $file = new self($dataMapper);
        $file->contenuto = base64_encode($contenuto);
        return $file;
    }

    public function getContenutoBinario(): string
    {
        return (string) base64_decode($this->contenuto, true);
    }
}

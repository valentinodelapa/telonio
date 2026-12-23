<?php

namespace Oneri\Application\Forms;

use Anagrafica\Application\Entities\Soggetto;
use Oneri\Application\Entities\DocumentoRichiesto;
use Oneri\Application\Enumerations\StatoDocumento;
use SismaFramework\Core\BaseClasses\BaseForm;
use SismaFramework\Core\Enumerations\FilterType;

class DocumentoRichiestoForm extends BaseForm
{

    private array $familiari = [];

    public function impostaFamiliari(array $familiari): self
    {
        $this->familiari = $familiari;
        return $this;
    }

    #[\Override]
    protected static function getEntityName(): string
    {
        return DocumentoRichiesto::class;
    }

    #[\Override]
    protected function injectRequest(): void
    {

    }

    #[\Override]
    protected function setFilterFieldsMode(): void
    {
        $this->addFilterFieldMode('descrizione', FilterType::isMaxLimitString, [150])
                ->addFilterFieldMode('tipoSpesa', FilterType::isEntity, [], true)
                ->addFilterFieldMode('familiare', FilterType::isEntity, [], true)
                ->addFilterFieldMode('stato', FilterType::isEnumeration)
                ->addFilterFieldMode('dataConsegna', FilterType::isDate, [], true);
    }

    #[\Override]
    protected function setEntityFromForm(): void
    {

    }

    #[\Override]
    protected function customFilter(): bool
    {
        $valido = true;
        $familiare = $this->entityData->familiare;
        if (($familiare instanceof Soggetto) && (isset($this->familiari[$familiare->id]) === false)) {
            $this->formFilterError->familiareCustomMessage = 'Scegli un familiare collegato al contribuente in Anagrafica.';
            $valido = false;
        }
        if (($this->entityData->dataConsegna !== null) && ($this->entityData->stato !== StatoDocumento::consegnato)) {
            $this->formFilterError->dataConsegnaCustomMessage = 'La data di consegna si indica per i documenti consegnati.';
            $valido = false;
        }
        return $valido;
    }
}

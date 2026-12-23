<?php

namespace Oneri\Application\Forms;

use Anagrafica\Application\Entities\DocumentoIdentita;
use Oneri\Application\Entities\DelegaPrecompilata;
use SismaFramework\Core\BaseClasses\BaseForm;
use SismaFramework\Core\Enumerations\FilterType;

class DelegaPrecompilataForm extends BaseForm
{

    #[\Override]
    protected static function getEntityName(): string
    {
        return DelegaPrecompilata::class;
    }

    #[\Override]
    protected function injectRequest(): void
    {
        if (isset($this->request->input['numero']) && is_string($this->request->input['numero'])) {
            $this->addRequest('numero', strtoupper(trim($this->request->input['numero'])));
        }
    }

    #[\Override]
    protected function setFilterFieldsMode(): void
    {
        $this->addFilterFieldMode('numero', FilterType::isMaxLimitString, [16])
                ->addFilterFieldMode('dataConferimento', FilterType::isDate)
                ->addFilterFieldMode('tipoFirma', FilterType::isEnumeration)
                ->addFilterFieldMode('documentoIdentita', FilterType::isEntity, [], true)
                ->addFilterFieldMode('note', FilterType::isMaxLimitString, [255], true);
    }

    #[\Override]
    protected function setEntityFromForm(): void
    {

    }

    #[\Override]
    protected function customFilter(): bool
    {
        $documento = $this->entityData->documentoIdentita;
        if (($documento instanceof DocumentoIdentita) && ($documento->soggetto->id !== $this->entity->soggetto->id)) {
            $this->formFilterError->documentoIdentitaCustomMessage = 'Scegli un documento del contribuente.';
            return false;
        }
        if (($documento === null) && ($this->entityData->tipoFirma !== null) && ($this->entityData->tipoFirma->isDigitale() === false)) {
            $this->formFilterError->documentoIdentitaCustomMessage = 'Con la firma autografa o elettronica serve il documento di identità del contribuente.';
            return false;
        }
        return true;
    }
}

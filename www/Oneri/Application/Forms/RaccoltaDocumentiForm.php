<?php

namespace Oneri\Application\Forms;

use Oneri\Application\Entities\RaccoltaDocumenti;
use SismaFramework\Core\BaseClasses\BaseForm;
use SismaFramework\Core\Enumerations\FilterType;

class RaccoltaDocumentiForm extends BaseForm
{

    #[\Override]
    protected static function getEntityName(): string
    {
        return RaccoltaDocumenti::class;
    }

    #[\Override]
    protected function injectRequest(): void
    {

    }

    #[\Override]
    protected function setFilterFieldsMode(): void
    {
        $this->addFilterFieldMode('termineConsegna', FilterType::isDate, [], true)
                ->addFilterFieldMode('dataRichiesta', FilterType::isDate, [], true)
                ->addFilterFieldMode('note', FilterType::isMaxLimitString, [255], true);
    }

    #[\Override]
    protected function setEntityFromForm(): void
    {

    }

    #[\Override]
    protected function customFilter(): bool
    {
        return true;
    }
}

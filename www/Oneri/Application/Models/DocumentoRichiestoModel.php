<?php

namespace Oneri\Application\Models;

use Oneri\Application\Entities\DocumentoRichiesto;
use Oneri\Application\Entities\RaccoltaDocumenti;
use SismaFramework\Orm\CustomTypes\SismaCollection;
use SismaFramework\Orm\ExtendedClasses\DependentModel;
use SismaFramework\Orm\HelperClasses\Query;

class DocumentoRichiestoModel extends DependentModel
{

    #[\Override]
    protected function getEntityName(): string
    {
        return DocumentoRichiesto::class;
    }

    #[\Override]
    protected function appendSearchCondition(Query &$query, string $searchKey, array &$bindValues, array &$bindTypes): void
    {

    }

    public function getElenco(RaccoltaDocumenti $raccolta): SismaCollection
    {
        return $this->getByRaccoltaDocumenti($raccolta, null, ['id' => 'ASC']);
    }
}

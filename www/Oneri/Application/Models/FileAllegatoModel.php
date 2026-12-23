<?php

namespace Oneri\Application\Models;

use Oneri\Application\Entities\FileAllegato;
use SismaFramework\Orm\BaseClasses\BaseModel;
use SismaFramework\Orm\HelperClasses\Query;

class FileAllegatoModel extends BaseModel
{

    #[\Override]
    protected function getEntityName(): string
    {
        return FileAllegato::class;
    }

    #[\Override]
    protected function appendSearchCondition(Query &$query, string $searchKey, array &$bindValues, array &$bindTypes): void
    {

    }
}

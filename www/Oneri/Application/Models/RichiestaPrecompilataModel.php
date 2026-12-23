<?php

namespace Oneri\Application\Models;

use Oneri\Application\Entities\RichiestaPrecompilata;
use SismaFramework\Orm\CustomTypes\SismaCollection;
use SismaFramework\Orm\ExtendedClasses\DependentModel;
use SismaFramework\Orm\HelperClasses\Query;
use Telonio\Application\Entities\Studio;

class RichiestaPrecompilataModel extends DependentModel
{

    #[\Override]
    protected function getEntityName(): string
    {
        return RichiestaPrecompilata::class;
    }

    #[\Override]
    protected function appendSearchCondition(Query &$query, string $searchKey, array &$bindValues, array &$bindTypes): void
    {

    }

    public function getElenco(Studio $studio): SismaCollection
    {
        return $this->getByStudio($studio, null, ['anno' => 'DESC', 'id' => 'DESC']);
    }
}

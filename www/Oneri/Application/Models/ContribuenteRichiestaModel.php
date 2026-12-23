<?php

namespace Oneri\Application\Models;

use Oneri\Application\Entities\ContribuenteRichiesta;
use Oneri\Application\Entities\RichiestaPrecompilata;
use SismaFramework\Orm\CustomTypes\SismaCollection;
use SismaFramework\Orm\ExtendedClasses\DependentModel;
use SismaFramework\Orm\HelperClasses\Query;

class ContribuenteRichiestaModel extends DependentModel
{

    #[\Override]
    protected function getEntityName(): string
    {
        return ContribuenteRichiesta::class;
    }

    #[\Override]
    protected function appendSearchCondition(Query &$query, string $searchKey, array &$bindValues, array &$bindTypes): void
    {

    }

    public function getElenco(RichiestaPrecompilata $richiesta): SismaCollection
    {
        return $this->getByRichiestaPrecompilata($richiesta, null, ['id' => 'ASC']);
    }
}

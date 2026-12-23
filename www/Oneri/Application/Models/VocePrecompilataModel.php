<?php

namespace Oneri\Application\Models;

use Oneri\Application\Entities\Precompilata;
use Oneri\Application\Entities\VocePrecompilata;
use SismaFramework\Orm\CustomTypes\SismaCollection;
use SismaFramework\Orm\ExtendedClasses\DependentModel;
use SismaFramework\Orm\HelperClasses\Query;

class VocePrecompilataModel extends DependentModel
{

    #[\Override]
    protected function getEntityName(): string
    {
        return VocePrecompilata::class;
    }

    #[\Override]
    protected function appendSearchCondition(Query &$query, string $searchKey, array &$bindValues, array &$bindTypes): void
    {

    }

    public function getElenco(Precompilata $precompilata): SismaCollection
    {
        return $this->getByPrecompilata($precompilata, null, ['tipoSpesaId' => 'ASC']);
    }
}

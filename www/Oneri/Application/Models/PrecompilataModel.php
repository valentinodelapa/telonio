<?php

namespace Oneri\Application\Models;

use Anagrafica\Application\Entities\Soggetto;
use Oneri\Application\Entities\Precompilata;
use SismaFramework\Orm\ExtendedClasses\DependentModel;
use SismaFramework\Orm\HelperClasses\Query;

class PrecompilataModel extends DependentModel
{

    #[\Override]
    protected function getEntityName(): string
    {
        return Precompilata::class;
    }

    #[\Override]
    protected function appendSearchCondition(Query &$query, string $searchKey, array &$bindValues, array &$bindTypes): void
    {

    }

    public function getPerAnno(Soggetto $soggetto, int $anno): ?Precompilata
    {
        return $this->getBySoggettoAndAnno($soggetto, $anno)[0] ?? null;
    }
}

<?php

namespace Oneri\Application\Models;

use Anagrafica\Application\Entities\Soggetto;
use Oneri\Application\Entities\DelegaPrecompilata;
use SismaFramework\Orm\CustomTypes\SismaCollection;
use SismaFramework\Orm\ExtendedClasses\DependentModel;
use SismaFramework\Orm\HelperClasses\Query;

class DelegaPrecompilataModel extends DependentModel
{

    #[\Override]
    protected function getEntityName(): string
    {
        return DelegaPrecompilata::class;
    }

    #[\Override]
    protected function appendSearchCondition(Query &$query, string $searchKey, array &$bindValues, array &$bindTypes): void
    {

    }

    public function getElenco(Soggetto $soggetto): SismaCollection
    {
        return $this->getBySoggetto($soggetto, null, ['dataConferimento' => 'DESC']);
    }

    public function getUltima(Soggetto $soggetto): ?DelegaPrecompilata
    {
        return $this->getElenco($soggetto)[0] ?? null;
    }
}

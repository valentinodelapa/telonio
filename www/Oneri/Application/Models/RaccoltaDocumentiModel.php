<?php

namespace Oneri\Application\Models;

use Anagrafica\Application\Entities\Soggetto;
use Oneri\Application\Entities\RaccoltaDocumenti;
use SismaFramework\Orm\CustomTypes\SismaCollection;
use SismaFramework\Orm\ExtendedClasses\DependentModel;
use SismaFramework\Orm\HelperClasses\Query;
use Telonio\Application\Entities\Studio;

class RaccoltaDocumentiModel extends DependentModel
{

    #[\Override]
    protected function getEntityName(): string
    {
        return RaccoltaDocumenti::class;
    }

    #[\Override]
    protected function appendSearchCondition(Query &$query, string $searchKey, array &$bindValues, array &$bindTypes): void
    {

    }

    public function getPerAnno(Soggetto $soggetto, int $anno): ?RaccoltaDocumenti
    {
        return $this->getBySoggettoAndAnno($soggetto, $anno)[0] ?? null;
    }

    public function getPerStudio(Studio $studio): SismaCollection
    {
        return $this->getByStudio($studio, null, ['termineConsegna' => 'ASC']);
    }
}

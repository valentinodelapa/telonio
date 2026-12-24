<?php

namespace Oneri\Application\Models;

use Anagrafica\Application\Entities\Soggetto;
use Oneri\Application\Entities\Spesa;
use Oneri\Application\Enumerations\OrigineSpesa;
use SismaFramework\Orm\CustomTypes\SismaCollection;
use SismaFramework\Orm\ExtendedClasses\DependentModel;
use SismaFramework\Orm\HelperClasses\Query;
use Telonio\Application\Entities\Studio;

class SpesaModel extends DependentModel
{

    #[\Override]
    protected function getEntityName(): string
    {
        return Spesa::class;
    }

    #[\Override]
    protected function appendSearchCondition(Query &$query, string $searchKey, array &$bindValues, array &$bindTypes): void
    {

    }

    public function getPerAnno(Soggetto $soggetto, int $anno): SismaCollection
    {
        return $this->getBySoggettoAndAnno($soggetto, $anno, null, ['tipoSpesaId' => 'ASC', 'dataPagamento' => 'ASC', 'id' => 'ASC']);
    }

    public function getPerOrigine(Soggetto $soggetto, int $anno, OrigineSpesa $origine): array
    {
        return array_values(array_filter(iterator_to_array($this->getPerAnno($soggetto, $anno)), fn(Spesa $spesa) => $spesa->origine === $origine));
    }

    public function contaPerAnno(Studio $studio, int $anno): int
    {
        return $this->countByStudioAndAnno($studio, $anno);
    }

    public function contaDaCompletare(Studio $studio): int
    {
        return $this->countByStudioAndDaCompletare($studio, true);
    }
}

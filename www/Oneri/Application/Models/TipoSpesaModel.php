<?php

namespace Oneri\Application\Models;

use Oneri\Application\Entities\TipoSpesa;
use SismaFramework\Orm\BaseClasses\BaseModel;
use SismaFramework\Orm\HelperClasses\Query;

class TipoSpesaModel extends BaseModel
{

    #[\Override]
    protected function getEntityName(): string
    {
        return TipoSpesa::class;
    }

    #[\Override]
    protected function appendSearchCondition(Query &$query, string $searchKey, array &$bindValues, array &$bindTypes): void
    {

    }

    public function getValidiNellAnno(int $anno): array
    {
        $tipi = array_filter(iterator_to_array($this->getEntityCollection(null, ['id' => 'ASC'])), fn(TipoSpesa $tipo) => $tipo->isValidoNellAnno($anno));
        return array_values($tipi);
    }

    public function getPerCampo(string $campo, ?int $codice, int $anno): ?TipoSpesa
    {
        foreach ($this->getValidiNellAnno($anno) as $tipo) {
            if (($tipo->campo === $campo) && ($tipo->codice === $codice)) {
                return $tipo;
            }
        }
        return null;
    }
}

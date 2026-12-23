<?php

namespace Oneri\Application\Interfaces;

use Anagrafica\Application\Entities\Soggetto;
use SismaFramework\Orm\HelperClasses\DataMapper;

interface FonteDichiarazionePrecedente
{

    public function __construct(DataMapper $dataMapper);

    public function getDatiRichiestaPrecompilata(Soggetto $soggetto, int $annoImposta): ?DatiDichiarazionePrecedente;
}

<?php

namespace Oneri\Application\Services;

use Anagrafica\Application\Entities\Soggetto;
use Oneri\Application\Interfaces\DatiDichiarazionePrecedente;
use Oneri\Application\Interfaces\FonteDichiarazionePrecedente;
use SismaFramework\Orm\HelperClasses\DataMapper;

class DichiarazioniPrecedenti
{

    public const CLASSE_FONTE = '\\Application\\Services\\DichiarazionePrecedente';

    private ?array $fonti;

    public function __construct(private DataMapper $dataMapper = new DataMapper(), ?array $fonti = null)
    {
        $this->fonti = $fonti;
    }

    public function trova(Soggetto $soggetto, int $annoImposta): ?DatiDichiarazionePrecedente
    {
        foreach ($this->getFonti() as $fonte) {
            $dati = $fonte->getDatiRichiestaPrecompilata($soggetto, $annoImposta);
            if ($dati !== null) {
                return $dati;
            }
        }
        return null;
    }

    public function getFonti(): array
    {
        if ($this->fonti === null) {
            $this->fonti = [];
            foreach (\Config\MODULE_FOLDERS as $modulo) {
                $classe = $modulo . self::CLASSE_FONTE;
                if (class_exists($classe) && is_subclass_of($classe, FonteDichiarazionePrecedente::class)) {
                    $this->fonti[$modulo] = new $classe($this->dataMapper);
                }
            }
        }
        return $this->fonti;
    }
}

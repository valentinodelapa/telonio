<?php

namespace Oneri\Application\Services;

use Anagrafica\Application\Entities\Soggetto;
use Anagrafica\Application\Enumerations\RuoloLegame;
use Anagrafica\Application\Models\LegameModel;
use SismaFramework\Orm\HelperClasses\DataMapper;

class FamiliariContribuente
{

    public function __construct(private DataMapper $dataMapper = new DataMapper())
    {

    }

    public function getFamiliari(Soggetto $soggetto): array
    {
        $legameModel = new LegameModel($this->dataMapper);
        $familiari = [];
        foreach ($legameModel->getBySoggetto($soggetto) as $legame) {
            if ($legame->ruolo->isFamiliare()) {
                $familiari[$legame->soggettoCollegato->id] = $legame->soggettoCollegato;
            }
        }
        foreach ($legameModel->getBySoggettoCollegato($soggetto) as $legame) {
            if ($legame->ruolo === RuoloLegame::coniuge) {
                $familiari[$legame->soggetto->id] = $legame->soggetto;
            }
        }
        return $familiari;
    }

    public function getScelte(Soggetto $soggetto): array
    {
        return array_map(fn(Soggetto $familiare) => $familiare->nominativo . ' - ' . $familiare->codiceFiscale, $this->getFamiliari($soggetto));
    }
}

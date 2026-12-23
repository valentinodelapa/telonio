<?php

namespace Dichiarativi\Application\Services;

use Anagrafica\Application\Entities\Soggetto;
use Dichiarativi\Application\Entities\Dichiarazione;
use Dichiarativi\Application\Enumerations\ModelloDichiarativo;
use Dichiarativi\Application\Models\DichiarazioneModel;
use Oneri\Application\Interfaces\DatiDichiarazionePrecedente;
use Oneri\Application\Interfaces\FonteDichiarazionePrecedente;
use SismaFramework\Orm\HelperClasses\DataMapper;

class DichiarazionePrecedente implements FonteDichiarazionePrecedente
{

    private const CAMPI = [
        ModelloDichiarativo::modello730->value => ['PL011001', 'PL060001'],
        ModelloDichiarativo::redditiPf->value => ['RN001005', 'RN034001'],
    ];

    public function __construct(private DataMapper $dataMapper = new DataMapper())
    {

    }

    #[\Override]
    public function getDatiRichiestaPrecompilata(Soggetto $soggetto, int $annoImposta): ?DatiDichiarazionePrecedente
    {
        $model = new DichiarazioneModel($this->dataMapper);
        foreach ([ModelloDichiarativo::modello730, ModelloDichiarativo::redditiPf] as $modello) {
            $dichiarazione = $model->getPerModello($soggetto, $modello, $annoImposta);
            if ($dichiarazione !== null) {
                return $this->leggiDati($dichiarazione);
            }
        }
        return null;
    }

    private function leggiDati(Dichiarazione $dichiarazione): DatiDichiarazionePrecedente
    {
        [$redditoComplessivo, $rigoDifferenza] = self::CAMPI[$dichiarazione->modello->value];
        $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper);
        return new DatiDichiarazionePrecedente($quadri->getImporto($redditoComplessivo, 1), $quadri->getImporto($rigoDifferenza, 1),
                $dichiarazione->modello->getLabel() . ' ' . ($dichiarazione->anno + 1));
    }
}

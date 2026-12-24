<?php

namespace Oneri\Application\Services\Precompilata;

use Oneri\Application\Entities\Precompilata;
use Oneri\Application\Entities\Spesa;
use Oneri\Application\Entities\TipoSpesa;
use Oneri\Application\Enumerations\OrigineSpesa;
use Oneri\Application\Models\SpesaModel;
use Oneri\Application\Models\VocePrecompilataModel;
use SismaFramework\Orm\HelperClasses\DataMapper;

class ConfrontoPrecompilata
{

    public const DESCRIZIONE_INTEGRAZIONE = 'Dalla dichiarazione precompilata';

    public function __construct(private DataMapper $dataMapper = new DataMapper())
    {

    }

    public function getRighe(Precompilata $precompilata): array
    {
        $righe = [];
        foreach ((new VocePrecompilataModel($this->dataMapper))->getElenco($precompilata) as $voce) {
            $righe[$voce->tipoSpesa->id] ??= $this->rigaVuota($voce->tipoSpesa);
            $righe[$voce->tipoSpesa->id]['precompilata'] += $voce->importo;
            $righe[$voce->tipoSpesa->id]['codiceFiscale'] ??= $voce->codiceFiscale;
        }
        foreach ((new SpesaModel($this->dataMapper))->getPerAnno($precompilata->soggetto, $precompilata->anno) as $spesa) {
            if ($spesa->daCompletare) {
                continue;
            }
            $righe[$spesa->tipoSpesa->id] ??= $this->rigaVuota($spesa->tipoSpesa);
            $colonna = $spesa->origine === OrigineSpesa::precompilata ? 'integrato' : 'archivio';
            $righe[$spesa->tipoSpesa->id][$colonna] += $spesa->isAmmessa() ? $spesa->getImportoACarico() : 0.0;
        }
        foreach ($righe as &$riga) {
            $riga['differenza'] = round($riga['precompilata'] - $riga['archivio'] - $riga['integrato'], 2);
        }
        ksort($righe);
        return array_values($righe);
    }

    public function integra(Precompilata $precompilata, ?TipoSpesa $soloTipo = null): int
    {
        $integrate = 0;
        foreach ($this->getRighe($precompilata) as $riga) {
            if (($riga['differenza'] <= 0) || (($soloTipo !== null) && ($riga['tipoSpesa']->id !== $soloTipo->id))) {
                continue;
            }
            $this->dataMapper->save($this->creaSpesaIntegrativa($precompilata, $riga));
            $integrate++;
        }
        return $integrate;
    }

    private function creaSpesaIntegrativa(Precompilata $precompilata, array $riga): Spesa
    {
        $spesa = new Spesa($this->dataMapper);
        $spesa->studio = $precompilata->studio;
        $spesa->soggetto = $precompilata->soggetto;
        $spesa->anno = $precompilata->anno;
        $spesa->tipoSpesa = $riga['tipoSpesa'];
        $spesa->importo = $riga['differenza'];
        $spesa->riepilogativa = true;
        $spesa->esenteTracciabilita = true;
        $spesa->origine = OrigineSpesa::precompilata;
        $spesa->descrizione = self::DESCRIZIONE_INTEGRAZIONE;
        $spesa->codiceFiscaleFornitore = $riga['codiceFiscale'];
        return $spesa;
    }

    private function rigaVuota(TipoSpesa $tipo): array
    {
        return ['tipoSpesa' => $tipo, 'precompilata' => 0.0, 'archivio' => 0.0, 'integrato' => 0.0, 'differenza' => 0.0, 'codiceFiscale' => null];
    }
}

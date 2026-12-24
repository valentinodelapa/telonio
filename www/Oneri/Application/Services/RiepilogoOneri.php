<?php

namespace Oneri\Application\Services;

use Anagrafica\Application\Entities\Soggetto;
use Oneri\Application\Entities\Spesa;
use Oneri\Application\Models\SpesaModel;
use SismaFramework\Orm\HelperClasses\DataMapper;

class RiepilogoOneri
{

    public const CAMPO_ASSEGNO_CONIUGE = 'RP022002';

    private array $avvisi = [];

    public function __construct(private DataMapper $dataMapper = new DataMapper())
    {

    }

    public function getVoci(Soggetto $soggetto, int $anno): array
    {
        return $this->calcolaVoci(iterator_to_array((new SpesaModel($this->dataMapper))->getPerAnno($soggetto, $anno)));
    }

    public function calcolaVoci(array $spese): array
    {
        $this->avvisi = [];
        $gruppi = [];
        $daCompletare = 0;
        foreach ($spese as $spesa) {
            if ($spesa->daCompletare) {
                $daCompletare++;
                continue;
            }
            if ($spesa->isAmmessa() === false) {
                $this->avvisi[] = sprintf('%s: spesa di %s euro pagata in contanti, esclusa (serve un pagamento tracciabile).', $spesa->tipoSpesa->getEtichetta(), number_format($spesa->importo, 2, ',', '.'));
                continue;
            }
            $chiave = $this->chiaveGruppo($spesa);
            $gruppi[$chiave] ??= ['spesa' => $spesa, 'importo' => 0.0];
            $gruppi[$chiave]['importo'] += $spesa->getImportoACarico();
        }
        if ($daCompletare > 0) {
            $this->avvisi[] = sprintf('%d documenti caricati sono ancora da completare: non sono compresi nei totali.', $daCompletare);
        }
        $voci = [];
        foreach ($gruppi as ['spesa' => $spesa, 'importo' => $importo]) {
            $voce = $this->creaVoce($spesa, $importo);
            if ($voce->importo > 0) {
                $voci[] = $voce;
            }
        }
        return $voci;
    }

    public function getAvvisi(): array
    {
        return $this->avvisi;
    }

    public static function totalePerTipo(array $voci): array
    {
        $totali = [];
        foreach ($voci as $voce) {
            $totali[$voce->tipoSpesa->id] = ($totali[$voce->tipoSpesa->id] ?? 0) + $voce->importo;
        }
        return $totali;
    }

    private function creaVoce(Spesa $spesa, float $importo): VoceOnere
    {
        $tipo = $spesa->tipoSpesa;
        $limite = $tipo->limiteRigo;
        if (($limite !== null) && ($importo > $limite)) {
            $this->avvisi[] = sprintf('%s%s: spese per %s euro ricondotte al limite di %s euro.', $tipo->getEtichetta(), $spesa->familiare === null ? '' : ' (' . $spesa->familiare->nominativo . ')',
                    number_format($importo, 2, ',', '.'), number_format($limite, 0, ',', '.'));
            $importo = $limite;
        }
        $familiare = $limite === null ? null : $spesa->familiare;
        $codiceFiscale = $tipo->campo === self::CAMPO_ASSEGNO_CONIUGE ? $spesa->codiceFiscaleFornitore : null;
        return new VoceOnere($tipo, (int) round($importo), $familiare, $codiceFiscale);
    }

    private function chiaveGruppo(Spesa $spesa): string
    {
        $tipo = $spesa->tipoSpesa;
        $chiave = (string) $tipo->id;
        if ($tipo->limiteRigo !== null) {
            $chiave .= '|' . ($spesa->familiare?->id ?? 'contribuente');
        }
        if ($tipo->campo === self::CAMPO_ASSEGNO_CONIUGE) {
            $chiave .= '|' . strtoupper((string) $spesa->codiceFiscaleFornitore);
        }
        return $chiave;
    }
}

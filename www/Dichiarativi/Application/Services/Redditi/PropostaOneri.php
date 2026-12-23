<?php

namespace Dichiarativi\Application\Services\Redditi;

use Anagrafica\Application\Entities\Soggetto;
use Dichiarativi\Application\Services\QuadriDichiarazione;
use Oneri\Application\Services\RiepilogoOneri;
use Oneri\Application\Services\VoceOnere;
use SismaFramework\Orm\HelperClasses\DataMapper;

class PropostaOneri
{

    private const RIGHI_PER_CAMPO = [
        'RP007002' => [7],
        'RP008002' => [8, 9, 10, 11, 12, 13],
        'RP022002' => [22],
        'RP026002' => [26],
    ];
    private const RIGHI_PREVIDENZA = [
        'RP027002' => 27,
        'RP028002' => 28,
        'RP029002' => 29,
        'RP030002' => 30,
    ];

    private array $voci = [];
    private array $avvisi = [];

    public function __construct(private DataMapper $dataMapper = new DataMapper())
    {

    }

    public function carica(Soggetto $soggetto, int $anno): self
    {
        $riepilogo = new RiepilogoOneri($this->dataMapper);
        $this->voci = $riepilogo->getVoci($soggetto, $anno);
        $this->avvisi = array_map(fn(string $avviso) => 'Oneri: ' . $avviso, $riepilogo->getAvvisi());
        return $this;
    }

    public function impostaVoci(array $voci): self
    {
        $this->voci = $voci;
        return $this;
    }

    public function getModuliNecessari(): int
    {
        $moduli = 1;
        foreach (self::RIGHI_PER_CAMPO as $campo => $righi) {
            $moduli = max($moduli, (int) ceil(count($this->getVociDelCampo($campo)) / count($righi)));
        }
        return $moduli;
    }

    public function proponiRighi(QuadriDichiarazione $quadri): void
    {
        foreach ($this->getTotaliCampiSingoli() as $campo => $importo) {
            $quadri->proponi($campo, $importo, 1);
        }
        foreach (self::RIGHI_PER_CAMPO as $campo => $righi) {
            foreach ($this->getVociDelCampo($campo) as $voce) {
                $this->proponiRigo($quadri, $voce, $righi);
            }
        }
    }

    public function getAvvisi(): array
    {
        return $this->avvisi;
    }

    public function getPrevidenzaDiretta(): array
    {
        $perRigo = [];
        foreach ($this->voci as $voce) {
            $rigo = self::RIGHI_PREVIDENZA[$voce->getCampo()] ?? null;
            if ($rigo !== null) {
                $perRigo[$rigo] = ($perRigo[$rigo] ?? 0) + $voce->importo;
            }
        }
        return $perRigo;
    }

    private function proponiRigo(QuadriDichiarazione $quadri, VoceOnere $voce, array $righi): void
    {
        [$modulo, $rigo] = $this->rigoLibero($quadri, $righi);
        $quadri->proponi(sprintf('RP%03d001', $rigo), $voce->codiceFiscale ?? $voce->getCodice(), $modulo);
        $quadri->proponi(sprintf('RP%03d002', $rigo), $voce->importo, $modulo);
    }

    private function rigoLibero(QuadriDichiarazione $quadri, array $righi): array
    {
        for ($modulo = 1;; $modulo++) {
            foreach ($righi as $rigo) {
                if (($quadri->get(sprintf('RP%03d001', $rigo), $modulo) === null) && ($quadri->get(sprintf('RP%03d002', $rigo), $modulo) === null)) {
                    return [$modulo, $rigo];
                }
            }
        }
    }

    private function getTotaliCampiSingoli(): array
    {
        $totali = [];
        foreach ($this->voci as $voce) {
            if ((isset(self::RIGHI_PER_CAMPO[$voce->getCampo()]) === false) && (isset(self::RIGHI_PREVIDENZA[$voce->getCampo()]) === false)) {
                $totali[$voce->getCampo()] = ($totali[$voce->getCampo()] ?? 0) + $voce->importo;
            }
        }
        return $totali;
    }

    private function getVociDelCampo(string $campo): array
    {
        return array_values(array_filter($this->voci, fn(VoceOnere $voce) => $voce->getCampo() === $campo));
    }
}

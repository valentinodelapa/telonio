<?php

namespace Dichiarativi\Application\Services\Modello730;

use Dichiarativi\Application\Entities\Dichiarazione;
use Dichiarativi\Application\Services\Iva\ControlliIva;
use Dichiarativi\Application\Services\QuadriDichiarazione;

/**
 * Controlli del modello 730: errori che impediscono la presentazione,
 * segnalazioni da confermare, avvertenze.
 */
class Controlli730
{

    /** Righi del 730 con le colonne obbligatorie quando il rigo è compilato */
    private const OBBLIGATORI = [
        'QA' => ['righi' => 6, 'colonne' => [2 => 'titolo', 4 => 'giorni di possesso', 5 => 'percentuale di possesso']],
        'QB' => ['righi' => 5, 'colonne' => [2 => 'utilizzo', 3 => 'giorni di possesso', 5 => 'percentuale di possesso']],
    ];

    /**
     * @return string[]
     */
    public function getErrori(Dichiarazione $dichiarazione, QuadriDichiarazione $quadri): array
    {
        $errori = [];
        if ($dichiarazione->soggetto->isPersonaFisica() === false) {
            $errori[] = 'Il modello 730 è solo per le persone fisiche.';
        }
        // frontespizio (circolare per la liquidazione, par. 19.1.2; specifiche tecniche, par. 3.4)
        if ($dichiarazione->vistoProfessionista === null) {
            $errori[] = 'Frontespizio: manca il professionista che presta l\'assistenza fiscale (visto di conformità), che trasmette il 730.';
        }
        if (($dichiarazione->sostituto === null) && ($dichiarazione->senzaSostituto === false)) {
            $errori[] = 'Frontespizio: manca il sostituto d\'imposta che effettua il conguaglio (o la casella dei dipendenti senza sostituto).';
        }
        if ($dichiarazione->dataConsegna === null) {
            $errori[] = 'Frontespizio: manca la data di consegna del 730.';
        }
        // rigo C14, colonna 1 (codice del punto 390 della CU) obbligatorio con i redditi di lavoro dipendente dei tipi 2, 3, 4, 8 e 9
        $dipendente = false;
        foreach ($quadri->getModuli() as $modulo) {
            for ($rigo = 1; $rigo <= 3; $rigo++) {
                $dipendente = $dipendente || in_array($quadri->getImporto(sprintf('QC%03d001', $rigo), $modulo), [2, 3, 4, 8, 9], true);
            }
        }
        if ($dipendente && ($quadri->get('QC014001', 1) === null)) {
            $errori[] = 'C14: manca il codice del trattamento integrativo (colonna 1, punto 390 della Certificazione Unica), obbligatorio con i redditi di lavoro dipendente.';
        }
        $rate = $quadri->get('QF006007', 1);
        if (($rate !== null) && (((int) $rate < 2) || ((int) $rate > 7))) {
            $errori[] = 'F6: il numero delle rate del saldo e del primo acconto (colonna 7) va da 2 a 7.';
        }
        foreach ($quadri->getModuli() as $modulo) {
            $etichetta = $modulo > 1 ? 'Mod. ' . $modulo . ', ' : '';
            foreach (self::OBBLIGATORI as $quadro => ['righi' => $righi, 'colonne' => $colonne]) {
                for ($rigo = 1; $rigo <= $righi; $rigo++) {
                    $codice = fn(int $colonna) => sprintf('%s%03d%03d', $quadro, $rigo, $colonna);
                    if ($quadri->get($codice(1), $modulo) === null) {
                        continue;
                    }
                    foreach ($colonne as $colonna => $nome) {
                        if ($quadri->get($codice($colonna), $modulo) === null) {
                            $errori[] = sprintf('%s%s%d: manca la colonna %d (%s).', $etichetta, substr($quadro, 1), $rigo, $colonna, $nome);
                        }
                    }
                }
            }
        }
        return $errori;
    }

    /**
     * @return string[]
     */
    public function getSegnalazioni(QuadriDichiarazione $quadri): array
    {
        return [];
    }

    /**
     * @return string[]
     */
    public function getAvvertenze(QuadriDichiarazione $quadri, ?Dichiarazione $dichiarazione = null): array
    {
        $avvertenze = array_values(array_filter([ControlliIva::getAvvisoVisto($dichiarazione)]));
        foreach (explode("\n", (string) $dichiarazione?->avvisi) as $avviso) {
            if (str_contains($avviso, 'il 730 non accoglie')) {
                $avvertenze[] = $avviso;
            }
        }
        return $avvertenze;
    }
}

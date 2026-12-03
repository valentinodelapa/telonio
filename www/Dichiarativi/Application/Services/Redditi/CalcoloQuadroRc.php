<?php

namespace Dichiarativi\Application\Services\Redditi;

use Dichiarativi\Application\Services\QuadriDichiarazione;

/**
 * Colonne calcolate del quadro RC, dai righi proposti dalle Certificazioni
 * Uniche o inseriti a mano (specifiche tecniche Redditi PF 2026):
 * - premi di risultato, rigo RC4, colonne da 10 a 13 (par. 8.1), imposta
 *   sostitutiva del 5 per cento (art. 1, comma 385, legge 207/2024);
 * - mance del settore turistico-alberghiero, rigo RC16, colonne da 8 a 11
 *   (par. 8.2), imposta sostitutiva del 5 per cento sul 30 per cento dei
 *   redditi del settore;
 * - erogazioni in natura, rigo RC17, colonne 3 e 4 (par. 8.3);
 * - quota esente dei canoni dei neoassunti, rigo RC18, colonna 2;
 * - quote esenti e somma dei redditi del rigo RC5 (frontalieri, Campione
 *   d'Italia, orfani, lavoro sportivo, par. 34.3 e 34.4, lavori
 *   socialmente utili) e rigo RC9 (compensi ippici esenti fino a 15.000
 *   euro). Quota esente delle pensioni degli orfani: fino a 1.000 euro
 *   (istruzioni del rigo RC1; la formula delle specifiche, 1.000 meno la
 *   pensione, sembra invertita).
 * Le colonne a importo unico (premi, mance, erogazioni in natura) sono
 * nel primo modulo.
 */
final class CalcoloQuadroRc
{

    public const ALIQUOTA_PREMI = 0.05;
    public const ALIQUOTA_MANCE = 0.05;
    public const QUOTA_MANCE = 0.3;
    public const ESENTE_FRONTALIERI = 10000;
    public const ESENTE_ORFANI = 1000;
    public const ESENTE_SPORTIVI = 15000;
    public const ESENTE_IPPICI = 15000;
    public const ESENTE_CANONI_NEOASSUNTI = 5000;
    private const LIMITI_BENEFIT = [1 => 3000, 2 => 4000, 3 => 5000];

    public static function proponi(QuadriDichiarazione $quadri): void
    {
        $moduli = $quadri->getModuli() ?: [1];
        $premi = [];
        $mance = [];
        $erogazioni = [];
        foreach ($moduli as $modulo) {
            $campo = fn(string $codice) => $quadri->getImporto($codice, $modulo);
            if (($quadri->get('RC004001', $modulo) !== null) || ($campo('RC004002') + $campo('RC004003') + $campo('RC004005') + $campo('RC004006') > 0)) {
                $premi[] = [$campo('RC004001'), $campo('RC004002'), $campo('RC004003'), $campo('RC004004'), $campo('RC004005'), $campo('RC004006')];
            }
            if ($campo('RC016001') + $campo('RC016002') + $campo('RC016003') + $campo('RC016004') > 0) {
                $mance[] = [$campo('RC016001'), $campo('RC016002'), $campo('RC016003'), $campo('RC016004')];
            }
            if ($campo('RC017001') + $campo('RC017002') > 0) {
                $erogazioni[] = [$campo('RC017001'), $campo('RC017002')];
            }
        }
        $casella = fn(string $codice) => $quadri->get($codice, 1) !== null;
        $esito = count($premi) === 0 ? [] : self::premi($premi, $casella('RC004007'), $casella('RC004008'), $casella('RC004009'));
        foreach ([10, 11, 12, 13] as $colonna) {
            $quadri->proponi(sprintf('RC004%03d', $colonna), ($esito[$colonna] ?? 0) ?: null, 1);
        }
        $esito = count($mance) === 0 ? [] : self::mance($mance, $casella('RC016005'), $casella('RC016006'), $casella('RC016007'));
        foreach ([8, 9, 10, 11] as $colonna) {
            $quadri->proponi(sprintf('RC016%03d', $colonna), ($esito[$colonna] ?? 0) ?: null, 1);
        }
        $esito = self::erogazioniInNatura($erogazioni);
        $quadri->proponi('RC017003', $esito[3] ?: null, 1);
        $quadri->proponi('RC017004', $esito[4] ?: null, 1);
        $quadri->proponi('RC018002', min(self::ESENTE_CANONI_NEOASSUNTI, $quadri->getImporto('RC018001', 1)) ?: null, 1);
        self::proponiRedditi($quadri, $moduli);
    }

    /**
     * Premi di risultato (par. 8.1): righi [codice, col. 2 ordinaria, col.
     * 3 sostitutiva, col. 4 ritenute, col. 5 benefit, col. 6 benefit
     * ordinari]; caselle delle colonne 7 (tassazione ordinaria), 8 (imposta
     * sostitutiva) e 9 (assenza dei requisiti).
     *
     * @param array<array{0: int, 1: int, 2: int, 3: int, 4: int, 5: int}> $righi
     * @return array<int, int> colonne da 10 a 13
     */
    public static function premi(array $righi, bool $ordinaria, bool $sostitutiva, bool $assenzaRequisiti): array
    {
        $totale = fn(int $colonna, ?int $codice = null) => array_sum(array_map(fn(array $rigo) => (($codice === null) || ($rigo[0] === $codice)) ? $rigo[$colonna] : 0, $righi));
        $esito = [10 => 0, 11 => 0, 12 => 0, 13 => 0];
        $ordinarie = $totale(1);
        $sostitutive = $totale(2);
        $ritenute = $totale(3);
        $benefit = [];
        $benefitOrdinari = 0;
        foreach (self::LIMITI_BENEFIT as $codice => $limite) {
            $benefit[$codice] = $totale(4, $codice);
            $benefitOrdinari += min($limite, $totale(5, $codice));
        }
        if ($assenzaRequisiti) {
            $esito[10] = $sostitutive + array_sum($benefit);
            $esito[13] = $ritenute;
            return $esito;
        }
        $premio = fn(int $codice) => $totale(1, $codice) + $totale(2, $codice) + $totale(4, $codice) + $totale(5, $codice);
        [$premio1, $premio2, $premio3] = [$premio(1), $premio(2), $premio(3)];
        $limite1 = $premio1 > 0 ? 3000 : 0;
        $limite2 = $premio2 <= 0 ? 0 : ($premio2 <= 3000 ? 3000 : min(4000, $premio2));
        if ($premio3 <= 0) {
            $limite3 = 0;
        } elseif ($premio2 === 0) {
            $limite3 = $premio3 <= 3000 ? 3000 : min(5000, $premio3);
        } elseif ($premio3 > 4000) {
            $limite3 = min(5000, $premio3);
        } else {
            $limite3 = $premio2 + $premio3 <= 3000 ? 3000 : min(4000, $premio2 + $premio3);
        }
        $limiteAgevolazione = max(0, max(3000, $limite1, $limite2, $limite3) - $benefitOrdinari);
        $eccedenti = 0;
        foreach (self::LIMITI_BENEFIT as $codice => $limite) {
            $eccedenti += max(0, $benefit[$codice] - $limite);
            $benefit[$codice] = min($limite, $benefit[$codice]);
        }
        $totaleBenefit = array_sum($benefit);
        if ($totaleBenefit > $limiteAgevolazione) {
            $capienza = 0;
            $incremento = $totaleBenefit - $limiteAgevolazione + $eccedenti;
        } else {
            $capienza = $limiteAgevolazione - $totaleBenefit;
            $incremento = $eccedenti;
        }
        $esito[10] = $incremento;
        if ($ordinaria) {
            $esito[10] = $incremento + $sostitutive;
            $esito[13] = $ritenute;
            return $esito;
        }
        if ($sostitutiva === false) {
            return $esito;
        }
        if ($sostitutive <= $capienza) {
            $esito[11] = min($capienza - $sostitutive, $ordinarie);
            $imposta = (int) round(min($esito[11] + $sostitutive, $capienza) * self::ALIQUOTA_PREMI) - $ritenute;
        } else {
            $esito[10] = $incremento + $sostitutive - $capienza;
            $imposta = (int) round($capienza * self::ALIQUOTA_PREMI) - $ritenute;
        }
        $esito[$imposta > 0 ? 12 : 13] = abs($imposta);
        return $esito;
    }

    /**
     * Mance (par. 8.2): righi [col. 1 redditi del settore, col. 2
     * ordinaria, col. 3 sostitutiva, col. 4 ritenute]; caselle delle
     * colonne 5 (tassazione ordinaria), 6 (imposta sostitutiva) e 7
     * (assenza dei requisiti).
     *
     * @param array<array{0: int, 1: int, 2: int, 3: int}> $righi
     * @return array<int, int> colonne da 8 a 11
     */
    public static function mance(array $righi, bool $ordinaria, bool $sostitutiva, bool $assenzaRequisiti): array
    {
        $totale = fn(int $colonna) => array_sum(array_column($righi, $colonna));
        $esito = [8 => 0, 9 => 0, 10 => 0, 11 => 0];
        [$settore, $ordinarie, $sostitutive, $ritenute] = [$totale(0), $totale(1), $totale(2), $totale(3)];
        if ($ordinaria || $assenzaRequisiti) {
            $esito[8] = $sostitutive;
            $esito[11] = $ritenute;
            return $esito;
        }
        if ($sostitutiva === false) {
            return $esito;
        }
        $limite = (int) round($settore * self::QUOTA_MANCE);
        $imponibile = $ordinarie + $sostitutive;
        if ($imponibile <= $limite) {
            $base = $imponibile;
            $esito[9] = $ordinarie;
        } else {
            $base = $limite;
            $differenza = $imponibile - $limite - $ordinarie;
            if ($differenza >= 0) {
                $esito[8] = $differenza;
            } else {
                $esito[9] = min(-$differenza, $ordinarie);
            }
        }
        $imposta = (int) round($base * self::ALIQUOTA_MANCE) - $ritenute;
        $esito[$imposta > 0 ? 10 : 11] = abs($imposta);
        return $esito;
    }

    /**
     * Erogazioni in natura (par. 8.3): righi [col. 1, col. 2 con figli a
     * carico]. Oltre il limite (1.000 euro, 2.000 con la colonna 2) le
     * somme escluse dal sostituto concorrono al reddito (col. 3); entro il
     * limite di 2.000 euro quelle oltre 1.000 tassate dal sostituto ne
     * escono (col. 4).
     *
     * @param array<array{0: int, 1: int}> $righi
     * @return array{3: int, 4: int}
     */
    public static function erogazioniInNatura(array $righi): array
    {
        $esito = [3 => 0, 4 => 0];
        if (count($righi) === 0) {
            return $esito;
        }
        $limite = array_sum(array_column($righi, 1)) > 0 ? 2000 : 1000;
        $totale = array_sum(array_column($righi, 0)) + array_sum(array_column($righi, 1));
        $base = array_column($righi, 0);
        if ($totale > $limite) {
            $esito[3] = array_sum(array_filter($base, fn(int $importo) => $importo <= 1000));
            if ($limite === 2000) {
                $esito[3] += array_sum(array_filter(array_column($righi, 1), fn(int $importo) => $importo <= 2000));
            }
        } elseif ($limite === 2000) {
            $esito[4] = array_sum(array_filter($base, fn(int $importo) => $importo > 1000));
        }
        return $esito;
    }

    /**
     * Quota esente del lavoro sportivo (par. 34.3 e 34.4): franchigia di
     * 15.000 euro dei dilettanti (codice 8) ripartita con i compensi dei
     * quadri LM (righi da LM22 a LM27 con il codice 2) e RE (rigo RE21,
     * col. 4), più quella dei professionisti under 23 (codice 9).
     */
    public static function quotaEsenteSportivi(int $dilettanti, int $professionisti, int $altriSportivi): int
    {
        $quota = 0;
        if ($dilettanti > 0) {
            $quota = min($dilettanti, (int) round(self::ESENTE_SPORTIVI * $dilettanti / ($dilettanti + $altriSportivi)));
        }
        return $quota + min(self::ESENTE_SPORTIVI, $professionisti);
    }

    /**
     * Righi RC5 e RC9.
     *
     * @param int[] $moduli
     */
    private static function proponiRedditi(QuadriDichiarazione $quadri, array $moduli): void
    {
        $perTipologia = array_fill_keys([1, 2, 3, 4, 7, 8, 9], 0);
        $orfaniNonCampione = 0;
        $redditi = 0;
        $assimilati = 0;
        $ippici = 0;
        foreach ($moduli as $modulo) {
            for ($rigo = 1; $rigo <= 3; $rigo++) {
                $tipologia = $quadri->getImporto(sprintf('RC%03d001', $rigo), $modulo);
                $importo = $quadri->getImporto(sprintf('RC%03d003', $rigo), $modulo);
                $redditi += $importo;
                $perTipologia[$tipologia] = ($perTipologia[$tipologia] ?? 0) + $importo;
                if (($tipologia === 7) && ($quadri->getImporto(sprintf('RC%03d004', $rigo), $modulo) !== 5)) {
                    $orfaniNonCampione += $importo;
                }
            }
            foreach ([7, 8] as $rigo) {
                $importo = $quadri->getImporto(sprintf('RC%03d002', $rigo), $modulo);
                $assimilati += $importo;
                if ($quadri->getImporto(sprintf('RC%03d003', $rigo), $modulo) === 3) {
                    $ippici += $importo;
                }
            }
        }
        $esenteIppici = min(self::ESENTE_IPPICI, $ippici);
        $quadri->proponi('RC009001', $esenteIppici ?: null, 1);
        $quadri->proponi('RC009002', ($assimilati - $esenteIppici) ?: null, 1);
        if ($redditi === 0) {
            foreach ([1, 2, 3, 4, 5, 6] as $colonna) {
                $quadri->proponi(sprintf('RC005%03d', $colonna), null, 1);
            }
            return;
        }
        $campione = CalcoloCampione::calcola($quadri)['abbattimenti'];
        $frontalieri = min(self::ESENTE_FRONTALIERI, $perTipologia[4]);
        $lavoroCampione = ($campione['lavoroIndeterminato'] ?? 0) + ($campione['lavoroDeterminato'] ?? 0);
        $pensioni = ($campione['pensione'] ?? 0) + ($campione['pensioneOrfani'] ?? 0) + min(self::ESENTE_ORFANI, $orfaniNonCampione);
        $sportiviLm = 0;
        foreach ($moduli as $modulo) {
            for ($rigo = 22; $rigo <= 27; $rigo++) {
                if ($quadri->getImporto(sprintf('LM%03d007', $rigo), $modulo) === 2) {
                    $sportiviLm += $quadri->getImporto(sprintf('LM%03d003', $rigo), $modulo);
                }
            }
        }
        $sportivi = self::quotaEsenteSportivi($perTipologia[8], $perTipologia[9], $sportiviLm + $quadri->getImporto('RE021004', 1));
        $quadri->proponi('RC005001', $frontalieri ?: null, 1);
        $quadri->proponi('RC005002', $lavoroCampione ?: null, 1);
        $quadri->proponi('RC005003', $pensioni ?: null, 1);
        $quadri->proponi('RC005004', $sportivi ?: null, 1);
        $quadri->proponi('RC005005', $perTipologia[3] ?: null, 1);
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $somma = $redditi + $q('RC004010') - $q('RC004011') + $q('RC016008') - $q('RC016009') - $frontalieri - $lavoroCampione - $pensioni - $sportivi
                + $q('RC017003') - $q('RC017004') + $q('RC018001') - $q('RC018002');
        $quadri->proponi('RC005006', max(0, $somma) ?: null, 1);
    }
}

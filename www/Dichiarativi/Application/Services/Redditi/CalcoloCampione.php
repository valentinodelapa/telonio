<?php

namespace Dichiarativi\Application\Services\Redditi;

use Dichiarativi\Application\Services\QuadriDichiarazione;

/**
 * Agevolazione dei redditi prodotti in euro dai residenti a Campione
 * d'Italia (art. 188-bis Tuir; specifiche tecniche Redditi PF 2026, par.
 * 16.1 e rigo RN26): abbattimento del 30 per cento, almeno 26.000 euro
 * ripartiti in proporzione, e riduzione dell'imposta netta del 50 per
 * cento in proporzione ai redditi agevolati. Redditi di lavoro dei righi
 * da RC1 a RC3 e da RC7 a RC8 con il codice 5 in "Altri dati", compensi
 * dei righi RL21 e altri redditi del quadro RL con il codice 5 o 7, gli
 * altri redditi dal rigo RP90.
 */
final class CalcoloCampione
{

    public const ABBATTIMENTO = 0.3;
    public const ABBATTIMENTO_MINIMO = 26000;
    public const QUOTA_COMPENSI_SPORTIVI = 30658;

    /** Codici della colonna 1 del rigo RP90 */
    private const CODICI_RP90 = [1 => 'dominicali', 2 => 'agrari', 3 => 'fabbricati', 6 => 'quadroRl', 7 => 'quadroRm', 8 => 'quadroRt', 9 => 'quadroRe', 10 => 'quadroRf', 11 => 'quadroRg', 12 => 'quadroRd', 13 => 'quadroRh'];

    /** Abbattimenti sottratti nel reddito complessivo (rigo RN1, col. 5); quelli del lavoro dipendente e della pensione sono nel rigo RC5 */
    public const DAL_REDDITO_COMPLESSIVO = ['dominicali', 'agrari', 'fabbricati', 'assegnoConiuge', 'assimilati', 'quadroRl', 'altriRedditiConDetrazione', 'quadroRm', 'quadroRt', 'quadroRe', 'quadroRh'];

    /** Redditi agevolati considerati nella riduzione dell'imposta (rigo RN26) */
    private const NELLA_RIDUZIONE = ['dominicali', 'agrari', 'fabbricati', 'lavoroIndeterminato', 'lavoroDeterminato', 'pensione', 'pensioneOrfani', 'assegnoConiuge', 'assimilati', 'quadroRl', 'attivitaSportive', 'altriRedditiConDetrazione', 'quadroRm', 'quadroRt'];

    /**
     * Importi agevolabili e abbattimenti per tipo di reddito (vuoti senza
     * redditi agevolati).
     *
     * @return array{agevolabili: array<string, int>, abbattimenti: array<string, int>}
     */
    public static function calcola(QuadriDichiarazione $quadri): array
    {
        $agevolabili = array_fill_keys(['dominicali', 'agrari', 'fabbricati', 'lavoroIndeterminato', 'lavoroDeterminato', 'pensione', 'pensioneOrfani', 'assegnoConiuge', 'assimilati',
            'quadroRl', 'attivitaSportive', 'altriRedditiConDetrazione', 'quadroRm', 'quadroRt', 'quadroRe', 'quadroRf', 'quadroRg', 'quadroRd', 'quadroRh'], 0);
        $rp90 = array_fill_keys(self::CODICI_RP90, 0);
        foreach ($quadri->getModuli() as $modulo) {
            $codice = $quadri->getImporto('RP090001', $modulo);
            if (isset(self::CODICI_RP90[$codice])) {
                $rp90[self::CODICI_RP90[$codice]] += $quadri->getImporto('RP090002', $modulo);
            }
            for ($rigo = 1; $rigo <= 3; $rigo++) {
                $campo = fn(int $colonna) => $quadri->getImporto(sprintf('RC%03d%03d', $rigo, $colonna), $modulo);
                if ($campo(4) !== 5) {
                    continue;
                }
                $chiave = match ($campo(1)) {
                    2 => $campo(2) === 2 ? 'lavoroDeterminato' : 'lavoroIndeterminato',
                    1 => 'pensione',
                    7 => 'pensioneOrfani',
                    default => null,
                };
                if ($chiave !== null) {
                    $agevolabili[$chiave] += $campo(3);
                }
            }
            foreach ([7, 8] as $rigo) {
                if ($quadri->getImporto(sprintf('RC%03d003', $rigo), $modulo) === 5) {
                    $agevolabili[$quadri->get(sprintf('RC%03d001', $rigo), $modulo) !== null ? 'assegnoConiuge' : 'assimilati'] += $quadri->getImporto(sprintf('RC%03d002', $rigo), $modulo);
                }
            }
            foreach (['RL014' => 2, 'RL015' => 2, 'RL016' => 2, 'RL025' => 2, 'RL026' => 3, 'RL027' => 2] as $rigo => $colonna) {
                if (in_array($quadri->getImporto($rigo . '001', $modulo), [5, 7], true)) {
                    $agevolabili['altriRedditiConDetrazione'] += $quadri->getImporto(sprintf('%s%03d', $rigo, $colonna), $modulo);
                }
            }
        }
        foreach ($rp90 as $chiave => $importo) {
            $agevolabili[$chiave] += $importo;
        }
        $compensiCampione = $quadri->getImporto('RL021002', 1);
        if ($compensiCampione > 0) {
            $quota = (int) round($compensiCampione / ($quadri->getImporto('RL021001', 1) + $compensiCampione) * self::QUOTA_COMPENSI_SPORTIVI);
            $agevolabili['attivitaSportive'] = max(0, $compensiCampione - $quota);
        }
        $agevolabili['quadroRl'] = max(0, $agevolabili['quadroRl'] - $compensiCampione - $agevolabili['altriRedditiConDetrazione']);
        $totale = array_sum($agevolabili);
        if ($totale === 0) {
            return ['agevolabili' => [], 'abbattimenti' => []];
        }
        $abbattimenti = array_map(fn(int $importo) => (int) round($importo * self::ABBATTIMENTO), $agevolabili);
        if (array_sum($abbattimenti) < self::ABBATTIMENTO_MINIMO) {
            $abbattimenti = array_map(fn(int $importo) => (int) round(min($importo, $importo / $totale * self::ABBATTIMENTO_MINIMO)), $agevolabili);
        }
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $abbattimenti['dominicali'] = min($abbattimenti['dominicali'], $q('RA023011'));
        $abbattimenti['agrari'] = min($abbattimenti['agrari'], $q('RA023012'));
        $abbattimenti['fabbricati'] = min($abbattimenti['fabbricati'], $q('RB010013') + $q('RB010019'));
        $abbattimenti['assimilati'] = min($abbattimenti['assimilati'], $q('RC009002'));
        $abbattimenti['assegnoConiuge'] = min($abbattimenti['assegnoConiuge'], $q('RC009002') - $abbattimenti['assimilati']);
        $abbattimenti['attivitaSportive'] = min($abbattimenti['attivitaSportive'], $q('RL022002'));
        $altriRl = $q('RL003002') + $q('RL004002') + $q('RL019001') + $q('RL032001') + $q('RL034001');
        $abbattimenti['altriRedditiConDetrazione'] = min($abbattimenti['altriRedditiConDetrazione'], $altriRl);
        $abbattimenti['quadroRl'] = min($abbattimenti['quadroRl'], $altriRl - $abbattimenti['altriRedditiConDetrazione']);
        $abbattimenti['quadroRt'] = min($abbattimenti['quadroRt'], $q('RT082001') + $q('RT082002') + $q('RT082003') + $q('RT086001'));
        $abbattimenti['quadroRd'] = min($abbattimenti['quadroRd'], $q('RD011001') + $q('RD012001'));
        return ['agevolabili' => $agevolabili, 'abbattimenti' => array_map(fn(int $importo) => max(0, $importo), $abbattimenti)];
    }

    /**
     * Abbattimenti da sottrarre nel reddito complessivo (rigo RN1).
     *
     * @param array<string, int> $abbattimenti
     */
    public static function getAbbattimentiReddito(array $abbattimenti): int
    {
        return array_sum(array_intersect_key($abbattimenti, array_flip(self::DAL_REDDITO_COMPLESSIVO)));
    }

    /**
     * Riduzione dell'imposta netta (rigo RN26): metà dell'imposta in
     * proporzione ai redditi agevolati al netto degli abbattimenti, più i
     * redditi prodotti a Campione del rigo RP91.
     *
     * @param array{agevolabili: array<string, int>, abbattimenti: array<string, int>} $campione
     */
    public static function riduzioneImposta(array $campione, QuadriDichiarazione $quadri, int $impostaNetta): int
    {
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $netto = array_sum(array_intersect_key($campione['agevolabili'], array_flip(self::NELLA_RIDUZIONE))) - array_sum($campione['abbattimenti'])
                + $q('RP091001') + $q('RP091002') + $q('RP091003') + $q('RP091004');
        $reddito = $q('RN001005') + $q('RS037016');
        if (($netto <= 0) || ($reddito <= 0) || ($impostaNetta <= 0)) {
            return 0;
        }
        return (int) round($impostaNetta * min(1, $netto / $reddito) * 0.5);
    }
}

<?php

namespace Dichiarativi\Application\Services\Modello730;

use Dichiarativi\Application\Services\QuadriDichiarazione;

/**
 * Dati variati della comunicazione dei dati rettificati del CAF o del
 * professionista (circolare per la liquidazione del mod. 730/2026, cap.
 * 23): ogni campo diverso da quello del 730 originario, con il codice del
 * quadro (lettera del quadro seguita da "D" per il dichiarante e "C" per il
 * coniuge; "PD" e "PC" per i familiari, "PL" per il prospetto di
 * liquidazione), il rigo, la colonna, il modulo e la casella del dato
 * rimosso.
 */
final class DatiRettificati730
{

    /**
     * @return list<array{quadro: string, rigo: int, colonna: int, modulo: int, rimosso: bool}>
     */
    public static function getRettifiche(QuadriDichiarazione $quadri, QuadriDichiarazione $originale, bool $coniuge = false): array
    {
        $attuali = $quadri->getValori();
        $originari = $originale->getValori();
        $rettifiche = [];
        foreach (array_unique(array_merge(array_keys($attuali), array_keys($originari))) as $modulo) {
            $codici = array_unique(array_merge(array_keys($attuali[$modulo] ?? []), array_keys($originari[$modulo] ?? [])));
            sort($codici);
            foreach ($codici as $codice) {
                // un campo svuotato a mano ha il valore vuoto
                $valore = ($attuali[$modulo][$codice]['valore'] ?? '') === '' ? null : $attuali[$modulo][$codice]['valore'];
                $precedente = ($originari[$modulo][$codice]['valore'] ?? '') === '' ? null : $originari[$modulo][$codice]['valore'];
                if ((string) $valore === (string) $precedente) {
                    continue;
                }
                $quadro = self::getQuadro($codice, $coniuge);
                if ($quadro === null) {
                    continue;
                }
                $rettifiche[] = ['quadro' => $quadro, 'rigo' => (int) substr($codice, 2, 3), 'colonna' => (int) substr($codice, 5, 3), 'modulo' => (int) $modulo,
                    'rimosso' => ($precedente !== null) && ($valore === null)];
            }
        }
        usort($rettifiche, fn(array $prima, array $seconda) => [$prima['quadro'], $prima['modulo'], $prima['rigo'], $prima['colonna']] <=> [$seconda['quadro'], $seconda['modulo'], $seconda['rigo'], $seconda['colonna']]);
        return $rettifiche;
    }

    /**
     * Codice del quadro della comunicazione dal codice del campo (QC014005,
     * FA003001, PL091003).
     */
    private static function getQuadro(string $codice, bool $coniuge): ?string
    {
        $prefisso = substr($codice, 0, 2);
        $persona = $coniuge ? 'C' : 'D';
        return match (true) {
            $prefisso === 'PL' => 'PL',
            $prefisso === 'FA' => 'P' . $persona,
            ($prefisso[0] === 'Q') && (strlen($prefisso) === 2) => $prefisso[1] . $persona,
            default => null,
        };
    }
}

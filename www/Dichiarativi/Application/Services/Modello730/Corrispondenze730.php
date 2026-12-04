<?php

namespace Dichiarativi\Application\Services\Modello730;

use Dichiarativi\Application\Enumerations\FormatoCampo;
use Dichiarativi\Application\Services\QuadriDichiarazione;
use Dichiarativi\Application\Services\TabelleRiferimento\TabelleDichiarativi;

/**
 * Corrispondenza tra i campi del modello 730 e quelli del modello Redditi
 * PF, sui quali lavora il motore di calcolo (sorgente
 * corrispondenze-730-<anno>.csv).
 *
 * Ogni riga indica i righi del 730 (es. "A1-A6"), i righi del Redditi PF
 * da cui vengono (es. "RA1-RA22") e le colonne: "colonna del 730=colonna
 * del PF", con "#valore" per un valore fisso (il tipo di reddito del rigo
 * D4 che corrisponde al rigo RL5 del PF) e "a+b" per una somma di colonne.
 * I righi compilati del PF, modulo dopo modulo, occupano in ordine i righi
 * del 730, passando ai moduli successivi quando quelli del modulo sono
 * finiti (22 terreni per modulo nel PF, 6 nel 730).
 *
 * Più righe dello stesso rigo del 730: se le colonne sono diverse
 * compilano lo stesso rigo (rigo F3 dalle eccedenze dei righi RN36, LC1,
 * RV4, RV12...), altrimenti ogni rigo del PF ne occupa uno nuovo (rigo D4
 * dai righi RL5, RL6... con il loro tipo di reddito).
 *
 * In senso inverso, i valori inseriti a mano nel 730 diventano valori
 * manuali del PF, così la proposta li mantiene nel calcolo; un rigo del
 * 730 va nel rigo del PF della riga i cui valori fissi corrispondono.
 */
class Corrispondenze730
{

    /** @var array<string, list<array{righi: list<int>, prefisso: string, righiPf: list<int>, prefissoPf: string, colonne: array<string, string>}>> righe per rigo del 730 */
    private array $gruppi = [];

    public function __construct(int $annoModello, string $cartella = TabelleDichiarativi::CARTELLA)
    {
        $nome = 'corrispondenze-730-' . $annoModello . '.csv';
        $file = @fopen($cartella . $nome, 'r') ?: throw new \RuntimeException('Corrispondenza dei campi del 730 con il Redditi PF non trovata: ' . $nome);
        $intestazione = fgetcsv($file, separator: ';', escape: '');
        if ($intestazione !== ['righi730', 'righiRPF', 'colonne']) {
            throw new \UnexpectedValueException($nome . ': intestazione attesa "righi730;righiRPF;colonne"');
        }
        while (($riga = fgetcsv($file, separator: ';', escape: '')) !== false) {
            if (count($riga) !== 3) {
                continue;
            }
            [$prefisso, $righi] = self::righi($riga[0], true);
            [$prefissoPf, $righiPf] = self::righi($riga[1], false);
            $colonne = [];
            foreach (preg_split('/\s+/', trim($riga[2])) as $coppia) {
                [$colonna, $sorgente] = explode('=', $coppia, 2);
                $colonne[self::colonna($colonna)] = $sorgente;
            }
            $this->gruppi[$riga[0]][] = ['righi' => $righi, 'prefisso' => $prefisso, 'righiPf' => $righiPf, 'prefissoPf' => $prefissoPf, 'colonne' => $colonne];
        }
        fclose($file);
    }

    /**
     * Campi del 730 proposti dai valori del Redditi PF (i valori inseriti a
     * mano nel 730 restano).
     */
    public function daRedditi(QuadriDichiarazione $redditi, QuadriDichiarazione $modello730): void
    {
        foreach ($this->gruppi as $righe) {
            $posti = [];
            foreach ($this->disponi($righe) as [$riga, $indice]) {
                $elementi = $this->elementiRedditi($redditi, $riga);
                foreach ($elementi as $numero => $valori) {
                    $posto = $indice === null ? count($posti) : ($indice + $numero);
                    $posti[$posto] = true;
                    $modulo = intdiv($posto, count($riga['righi'])) + 1;
                    $rigo = $riga['righi'][$posto % count($riga['righi'])];
                    foreach ($valori as $colonna => $valore) {
                        $codice = $riga['prefisso'] . sprintf('%03d', $rigo) . $colonna;
                        if ($modello730->haCampo($codice)) {
                            $modello730->proponi($codice, $valore, $modulo);
                        }
                    }
                }
            }
        }
    }

    /**
     * Valori del 730 inseriti a mano come valori manuali del Redditi PF.
     */
    public function versoRedditi(QuadriDichiarazione $modello730, QuadriDichiarazione $redditi): void
    {
        foreach ($this->gruppi as $righe) {
            $prima = $righe[0];
            $posizioniPf = [];
            foreach ($this->elementi730($modello730, $prima) as [$modulo, $rigo, $manuali]) {
                foreach ($righe as $numero => $riga) {
                    $valori = [];
                    $corrisponde = true;
                    foreach ($riga['colonne'] as $colonna => $sorgente) {
                        $codice = $riga['prefisso'] . sprintf('%03d', $rigo) . $colonna;
                        if (str_starts_with($sorgente, '#')) {
                            $corrisponde = $corrisponde && ((string) $modello730->get($codice, $modulo) === substr($sorgente, 1));
                            continue;
                        }
                        if (isset($manuali[$colonna])) {
                            $valori[explode('+', $sorgente)[0]] = $manuali[$colonna];
                        }
                    }
                    if (($corrisponde === false) || (count($valori) === 0)) {
                        continue;
                    }
                    $posto = $posizioniPf[$numero] ?? 0;
                    $posizioniPf[$numero] = $posto + 1;
                    $moduloPf = intdiv($posto, count($riga['righiPf'])) + 1;
                    $rigoPf = $riga['righiPf'][$posto % count($riga['righiPf'])];
                    foreach ($valori as $colonnaPf => $valore) {
                        $codicePf = $riga['prefissoPf'] . sprintf('%03d', $rigoPf) . self::colonna($colonnaPf);
                        if ($redditi->haCampo($codicePf)) {
                            $redditi->imposta($codicePf, $valore === '' ? null : $valore, $moduloPf);
                        }
                    }
                }
            }
        }
    }

    /**
     * Righe dello stesso rigo del 730 con l'indice da cui compilano: null
     * per le righe che occupano righi nuovi, l'indice della prima riga del
     * gruppo per quelle con colonne diverse che compilano gli stessi righi.
     *
     * @return list<array{0: array, 1: ?int}>
     */
    private function disponi(array $righe): array
    {
        $disposte = [];
        $colonneUsate = [];
        foreach ($righe as $riga) {
            $colonne = array_keys($riga['colonne']);
            $stessoRigo = (count($colonneUsate) > 0) && (count(array_intersect($colonne, $colonneUsate)) === 0);
            $disposte[] = [$riga, $stessoRigo ? 0 : null];
            $colonneUsate = $stessoRigo ? array_merge($colonneUsate, $colonne) : $colonne;
        }
        return $disposte;
    }

    /**
     * Righi compilati del PF per la riga, nell'ordine dei moduli e dei righi.
     *
     * @return list<array<string, string|int>> colonna del 730 => valore
     */
    private function elementiRedditi(QuadriDichiarazione $redditi, array $riga): array
    {
        $elementi = [];
        $moduli = $redditi->getModuli() ?: [1];
        sort($moduli);
        foreach ($moduli as $modulo) {
            foreach ($riga['righiPf'] as $rigo) {
                $valori = [];
                $compilato = false;
                foreach ($riga['colonne'] as $colonna => $sorgente) {
                    if (str_starts_with($sorgente, '#')) {
                        $valori[$colonna] = substr($sorgente, 1);
                        continue;
                    }
                    $codici = array_map(fn(string $parte) => $riga['prefissoPf'] . sprintf('%03d', $rigo) . self::colonna($parte), explode('+', $sorgente));
                    if (count($codici) > 1) {
                        $somma = 0;
                        foreach ($codici as $codice) {
                            $somma += $redditi->haCampo($codice) ? $redditi->getImporto($codice, $modulo) : 0;
                        }
                        $valore = $somma === 0 ? null : $somma;
                    } else {
                        $valore = $redditi->haCampo($codici[0]) ? $redditi->get($codici[0], $modulo) : null;
                        // codici di tre cifre (Stato estero) numerici nel PF e alfanumerici nel 730: con gli zeri iniziali ("071")
                        if (($valore !== null) && ($redditi->getCampo($codici[0])->formato === FormatoCampo::cifre3)) {
                            $valore = str_pad((string) $valore, 3, '0', STR_PAD_LEFT);
                        }
                    }
                    if (($valore !== null) && ($valore !== '')) {
                        $valori[$colonna] = $valore;
                        $compilato = true;
                    }
                }
                if ($compilato) {
                    $elementi[] = $valori;
                }
            }
        }
        return $elementi;
    }

    /**
     * Righi del 730 della riga con valori inseriti a mano, nell'ordine dei
     * moduli e dei righi.
     *
     * @return list<array{0: int, 1: int, 2: array<string, string>}> modulo, rigo, valori manuali per colonna
     */
    private function elementi730(QuadriDichiarazione $modello730, array $riga): array
    {
        $elementi = [];
        $moduli = $modello730->getModuli() ?: [1];
        sort($moduli);
        $colonne = [];
        foreach ($this->gruppi as $righe) {
            if ($righe[0] === $riga) {
                foreach ($righe as $altra) {
                    $colonne = array_merge($colonne, array_keys($altra['colonne']));
                }
            }
        }
        foreach ($moduli as $modulo) {
            foreach ($riga['righi'] as $rigo) {
                $manuali = [];
                foreach (array_unique($colonne) as $colonna) {
                    $codice = $riga['prefisso'] . sprintf('%03d', $rigo) . $colonna;
                    if ($modello730->haCampo($codice) && $modello730->isManuale($codice, $modulo)) {
                        $manuali[$colonna] = (string) $modello730->get($codice, $modulo);
                    }
                }
                if (count($manuali) > 0) {
                    $elementi[] = [$modulo, $rigo, $manuali];
                }
            }
        }
        return $elementi;
    }

    /**
     * Prefisso del codice e numeri dei righi: "A1-A6" (730: QA, righi 1-6),
     * "FA3-FA5", "RA1-RA22" (PF), "C0".
     *
     * @return array{0: string, 1: list<int>}
     */
    private static function righi(string $testo, bool $modello730): array
    {
        if (preg_match('/^([A-Z]{1,2})(\d{1,3})(?:-\1(\d{1,3}))?$/', trim($testo), $parti) !== 1) {
            throw new \UnexpectedValueException('Righi non validi nella corrispondenza del 730: ' . $testo);
        }
        $prefisso = ($modello730 && (strlen($parti[1]) === 1)) ? 'Q' . $parti[1] : $parti[1];
        return [$prefisso, range((int) $parti[2], (int) (($parti[3] ?? '') !== '' ? $parti[3] : $parti[2]))];
    }

    private static function colonna(string $colonna): string
    {
        return ctype_digit($colonna) ? sprintf('%03d', (int) $colonna) : str_pad($colonna, 3, '0', STR_PAD_LEFT);
    }
}

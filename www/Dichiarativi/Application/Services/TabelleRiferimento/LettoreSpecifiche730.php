<?php

namespace Dichiarativi\Application\Services\TabelleRiferimento;

/**
 * Campi del modello 730 (fornitura XML "73026") dallo schema XSD
 * ufficiale e dalla corrispondenza con i righi del modello.
 *
 * Le specifiche tecniche del 730 non danno un codice ai campi né dicono a
 * quale rigo e colonna del modello corrisponde ogni elemento: la
 * corrispondenza è nella sorgente mappa-730-<anno>.csv, ricavata dal
 * modello in PDF. Ogni riga indica un gruppo dello schema sotto
 * DatiContabili ("*" vale per PrimoModulo e per i moduli successivi), i
 * righi del modello (uno per occorrenza dei gruppi ripetuti, con "+n" per
 * le occorrenze sullo stesso rigo a partire dalla colonna n+1) e le
 * colonne dei dati del gruppo, in ordine o per nome ("Reddito=3"). Il
 * gruppo più specifico che contiene un dato vale per quel dato.
 *
 * I codici seguono il modello: "Q" e la lettera del quadro, numero del
 * rigo e della colonna (C14 colonna 5 = QC014005; le colonne con la
 * lettera come "8A" diventano "08A"); il prospetto dei familiari a carico
 * ha i codici FA del modello Redditi PF, il prospetto di liquidazione
 * (730-3) i codici PL con il numero del rigo del prospetto (rigo 60
 * "Differenza" = PL060001; nei righi a due colonne, dichiarante e coniuge,
 * la colonna 1: i valori del coniuge sono nella sua dichiarazione). Ogni codice ha il percorso XML
 * nel primo modulo e quello nei moduli successivi (vuoto se il dato c'è
 * solo nel primo modulo).
 *
 * @see https://www.agenziaentrate.gov.it/portale/specifiche-tecniche-2026-professionisti
 */
class LettoreSpecifiche730
{

    public const NAMESPACE_730 = 'urn:www.agenziaentrate.gov.it:specificheTecniche:sco:730';

    /** Formati del catalogo per i tipi dei dati comuni dello schema */
    private const FORMATI = ['DatoNP_Type' => 'NP', 'DatoNU_Type' => 'NU', 'DatoCB_Type' => 'CB', 'DatoCB12_Type' => 'CB12', 'DatoAN_Type' => 'AN', 'DatoCF_Type' => 'CF',
        'DatoCN_Type' => 'CN', 'DatoDT_Type' => 'DT', 'DatoDN_Type' => 'DN', 'DatoD6_Type' => 'D6', 'DatoPC_Type' => 'PC', 'DatoN1_Type' => 'N1', 'DatoDA_Type' => 'DA',
        'DatoGA_Type' => 'N3', 'DatoPI_Type' => 'PI', 'DatoQU_Type' => 'QU', 'DatoVP_Type' => 'VP'];

    /** Parti dello schema senza campi: prospetto rideterminato del 730 integrativo e annotazioni del prospetto di liquidazione */
    private const ESCLUSI = ['DatiContabili/ProspettoLiquidazione/PrimoModulo/ProspettoRideterminato/', 'DatiContabili/Prospetto_Annotazioni/'];

    /** @var string[] percorsi dello schema senza corrispondenza nella mappa */
    private array $nonMappati = [];

    /** @var array<string, bool> quadri con l'elemento PrimoModulo */
    private array $primoModulo = [];

    /**
     * @return string[]
     */
    public function getNonMappati(): array
    {
        return $this->nonMappati;
    }

    /**
     * Foglie dei dati contabili del dichiarante (Documento730 /
     * DichiarazioneDich / DatiContabili), con il percorso da DatiContabili.
     *
     * @return list<array{percorso: string, tipo: string, base: string}>
     */
    public static function getFoglie(SchemaXsd $schema): array
    {
        $documento = $schema->getElementoGlobale(self::NAMESPACE_730, 'Documento730') ?? throw new \RuntimeException('Elemento Documento730 non trovato nello schema 730');
        $figlio = function (\DOMElement $elemento, string $nome) use ($schema): \DOMElement {
            foreach ($schema->getFigli($schema->getTipo($schema->getDichiarazione($elemento))) as ['dichiarazione' => $dichiarazione]) {
                if ($dichiarazione->getAttribute('name') === $nome) {
                    return $dichiarazione;
                }
            }
            throw new \RuntimeException('Elemento ' . $nome . ' non trovato nello schema 730');
        };
        return $schema->getFoglie($figlio($figlio($documento, 'DichiarazioneDich'), 'DatiContabili'), 'DatiContabili');
    }

    /**
     * @param list<array{gruppo: string, righi: string, colonne: string}> $mappa righe di mappa-730-<anno>.csv
     * @return array<string, array{formato: string, descrizione: string, percorso: string, percorsoModuli: string}> codice => campo, in ordine di codice
     */
    public function leggi(SchemaXsd $schema, array $mappa): array
    {
        $this->nonMappati = [];
        $gruppi = [];
        foreach ($mappa as $riga) {
            $gruppo = 'DatiContabili/' . trim($riga['gruppo']);
            $gruppi[] = [
                'espressione' => '#^' . str_replace(['\*', '\[\]'], ['(?:PrimoModulo|Modulo\[\])', '\[\]'], preg_quote($gruppo, '#')) . '(?=/|$)#',
                'lunghezza' => strlen($gruppo),
                'righi' => array_map('trim', explode(',', $riga['righi'])),
                'colonne' => preg_split('/\s+/', trim($riga['colonne'])),
            ];
        }
        // gruppo più specifico di ogni foglia, e foglie di ogni gruppo nella stessa variante di modulo
        $assegnate = [];
        foreach (self::getFoglie($schema) as $foglia) {
            foreach (self::ESCLUSI as $escluso) {
                if (str_starts_with($foglia['percorso'], $escluso)) {
                    continue 2;
                }
            }
            $scelto = null;
            foreach ($gruppi as $indice => $gruppo) {
                if ((preg_match($gruppo['espressione'], $foglia['percorso'], $trovato) === 1) && (($scelto === null) || ($gruppo['lunghezza'] > $gruppi[$scelto]['lunghezza']))) {
                    $scelto = $indice;
                    $prefisso = $trovato[0];
                }
            }
            if ($scelto === null) {
                $this->nonMappati[] = $foglia['percorso'];
                continue;
            }
            $assegnate[$scelto][$prefisso][] = $foglia + ['relativo' => ltrim(substr($foglia['percorso'], strlen($prefisso)), '/')];
        }
        $campi = [];
        foreach ($assegnate as $indice => $varianti) {
            $gruppo = $gruppi[$indice];
            foreach ($varianti as $prefisso => $foglie) {
                $perNome = str_contains(implode(' ', $gruppo['colonne']), '=');
                $colonne = [];
                if ($perNome) {
                    foreach ($gruppo['colonne'] as $coppia) {
                        [$nome, $colonna] = explode('=', $coppia, 2);
                        $colonne[$nome] = $colonna;
                    }
                }
                $successivi = str_contains($prefisso, '/Modulo[]');
                $soloModuli = $successivi && !$this->haPrimoModulo($schema, $prefisso);
                $unico = !$successivi && !str_contains($prefisso, '/PrimoModulo');
                foreach ($foglie as $posizione => $foglia) {
                    $colonna = $perNome ? ($colonne[$foglia['relativo']] ?? null) : ($gruppo['colonne'][$posizione] ?? null);
                    if ($colonna === null) {
                        $this->nonMappati[] = $foglia['percorso'];
                        continue;
                    }
                    $ripetuto = str_ends_with($prefisso, '[]');
                    foreach ($ripetuto ? $gruppo['righi'] : [$gruppo['righi'][0]] as $occorrenza => $rigo) {
                        $scostamento = 0;
                        if (preg_match('/^(.+)\+(\d+)$/', $rigo, $parti) === 1) {
                            [$rigo, $scostamento] = [$parti[1], (int) $parti[2]];
                        }
                        $codice = self::codice($rigo, $colonna, $scostamento);
                        $percorso = $ripetuto ? substr($prefisso, 0, -2) . '[' . ($occorrenza + 1) . ']' . substr($foglia['percorso'], strlen($prefisso)) : $foglia['percorso'];
                        $campi[$codice] ??= ['formato' => self::FORMATI[$foglia['base']] ?? 'AN', 'descrizione' => LettoreSpecificheIrap::getDescrizione($percorso), 'percorso' => '', 'percorsoModuli' => ''];
                        if ($soloModuli) {
                            $campi[$codice]['percorso'] = $percorso;
                            $campi[$codice]['percorsoModuli'] = $percorso;
                        } elseif ($successivi && !$unico) {
                            $campi[$codice]['percorsoModuli'] = $percorso;
                        } else {
                            $campi[$codice]['percorso'] = $percorso;
                        }
                    }
                }
            }
        }
        ksort($campi);
        return $campi;
    }

    /**
     * Codice del campo: "C14" colonna "5" = QC014005, "FA2" colonna "A07" =
     * FA002A07, colonna "8A" = ...08A.
     */
    public static function codice(string $rigo, string $colonna, int $scostamento = 0): string
    {
        if (preg_match('/^(FA|PL|[A-Z])(\d{1,3})$/', $rigo, $parti) !== 1) {
            throw new \InvalidArgumentException('Rigo del modello 730 non valido nella mappa: ' . $rigo);
        }
        $prefisso = strlen($parti[1]) === 2 ? $parti[1] : 'Q' . $parti[1];
        if (ctype_digit($colonna)) {
            $colonna = sprintf('%03d', (int) $colonna + $scostamento);
        }
        return $prefisso . sprintf('%03d', (int) $parti[2]) . str_pad($colonna, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Il quadro del gruppo ha l'elemento PrimoModulo (altrimenti tutti i
     * moduli sono elementi "Modulo").
     */
    private function haPrimoModulo(SchemaXsd $schema, string $prefisso): bool
    {
        $quadro = explode('/', $prefisso)[1] ?? '';
        if (!isset($this->primoModulo[$quadro])) {
            $this->primoModulo[$quadro] = false;
            foreach (self::getFoglie($schema) as $foglia) {
                if (str_starts_with($foglia['percorso'], 'DatiContabili/' . $quadro . '/PrimoModulo/')) {
                    $this->primoModulo[$quadro] = true;
                    break;
                }
            }
        }
        return $this->primoModulo[$quadro];
    }
}

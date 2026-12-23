<?php

namespace Dichiarativi\Application\Services\Redditi;

use Anagrafica\Application\Entities\Soggetto;
use Dichiarativi\Application\Entities\CertificazioneUnica;
use Dichiarativi\Application\Models\CertificazioneUnicaModel;
use Dichiarativi\Application\Models\ValoreCertificazioneUnicaModel;
use Dichiarativi\Application\Services\QuadriDichiarazione;
use Dichiarativi\Application\Services\Redditi\PuntiCertificazioneUnica as Punti;
use SismaFramework\Orm\HelperClasses\DataMapper;

/**
 * Certificazioni Uniche da dichiarare (non conguagliate) nel modello
 * Redditi PF, con i punti citati dalle istruzioni (fascicolo 1):
 * - quadro RC: righi da RC1 a RC3 (lavoro dipendente e pensione, con i
 *   frontalieri, le pensioni degli orfani, i lavori socialmente utili, i
 *   redditi prodotti a Campione d'Italia e il lavoro sportivo), RC4 premi
 *   di risultato, RC6 giorni, RC7 e RC8 assimilati (compensi ippici), da
 *   RC10 a RC12 ritenute, RC14 riduzione della pressione fiscale, RC15
 *   comparto sicurezza, da RC16 a RC18 mance, erogazioni in natura e
 *   canoni dei neoassunti; le colonne calcolate con CalcoloQuadroRc;
 * - righi da RP27 a RP30 (previdenza complementare) e RN41;
 * - crediti e acconti dell'assistenza fiscale 730 dell'anno precedente
 *   per i quadri RN, RV e LC, addizionale comunale sospesa.
 */
final class CertificazioniLavoro
{

    public const LIMITE_PREVIDENZA = 5165;

    /** @var string[] */
    private array $avvisi = [];

    /** Giorni dei rapporti contemporanei, contati una volta sola anche nel rigo RC14, col. 8 */
    private int $sovrapposti = 0;

    private array $previdenzaDiretta = [];

    /**
     * @param array<array{0: CertificazioneUnica, 1: array<int, float>}> $certificazioni certificazione e valori per punto
     */
    public function __construct(private array $certificazioni = [])
    {

    }

    public function aggiungiPrevidenzaDiretta(array $perRigo): self
    {
        foreach ($perRigo as $rigo => $importo) {
            $this->previdenzaDiretta[$rigo] = ($this->previdenzaDiretta[$rigo] ?? 0) + $importo;
        }
        return $this;
    }

    public static function carica(DataMapper $dataMapper, Soggetto $soggetto, int $anno): self
    {
        $valoreModel = new ValoreCertificazioneUnicaModel($dataMapper);
        return new self(array_map(fn(CertificazioneUnica $certificazione) => [$certificazione, $valoreModel->getValori($certificazione)],
                        (new CertificazioneUnicaModel($dataMapper))->getDaDichiarare($soggetto, $anno)));
    }

    /**
     * @return string[]
     */
    public function getAvvisi(): array
    {
        return $this->avvisi;
    }

    /**
     * Somma dei punti indicati, arrotondata all'euro.
     */
    public function somma(int ...$punti): int
    {
        $totale = 0.0;
        foreach ($this->certificazioni as [, $valori]) {
            foreach ($punti as $punto) {
                $totale += $valori[$punto] ?? 0.0;
            }
        }
        return (int) round($totale);
    }

    /**
     * Quadro RC, righi da RP27 a RP30 e RN41. Senza certificazioni calcola
     * solo le colonne dei righi del quadro RC inseriti a mano.
     */
    public function proponi(QuadriDichiarazione $quadri, int $anno): void
    {
        $this->avvisi = [];
        if (count($this->certificazioni) === 0) {
            if ($this->haQuadroRc($quadri)) {
                CalcoloQuadroRc::proponi($quadri);
            }
            if ($this->previdenzaDiretta !== []) {
                $this->proponiPrevidenza($quadri);
            }
            return;
        }
        $righi = [];
        $assimilati = [];
        $premi = [];
        $mance = [];
        $erogazioni = [];
        foreach ($this->certificazioni as [, $valori]) {
            $punto = fn(int $numero) => (int) round($valori[$numero] ?? 0.0);
            array_push($righi, ...$this->getRighi($punto));
            array_push($assimilati, ...$this->getAssimilati($punto));
            foreach ([[Punti::PREMI_CODICE, Punti::PREMI_ORDINARIA, Punti::PREMI_SOSTITUTIVA, Punti::PREMI_RITENUTE, Punti::PREMI_BENEFIT, Punti::PREMI_BENEFIT_ORDINARIA],
                [Punti::PREMI_CODICE_2, Punti::PREMI_ORDINARIA_2, Punti::PREMI_SOSTITUTIVA_2, Punti::PREMI_RITENUTE_2, Punti::PREMI_BENEFIT_2, Punti::PREMI_BENEFIT_ORDINARIA_2]] as $punti) {
                $premio = array_map($punto, $punti);
                if (array_sum($premio) > 0) {
                    $premi[] = $premio;
                }
            }
            $mancia = [$punto(Punti::MANCE_REDDITO_TURISTICO), $punto(Punti::MANCE_ORDINARIA), $punto(Punti::MANCE_SOSTITUTIVA), $punto(Punti::MANCE_RITENUTE)];
            if (array_sum($mancia) > 0) {
                $mance[] = $mancia;
            }
            $erogazione = [$punto(Punti::EROGAZIONI_IN_NATURA), $punto(Punti::EROGAZIONI_IN_NATURA_FIGLI)];
            if (array_sum($erogazione) > 0) {
                $erogazioni[] = $erogazione;
            }
        }
        foreach ($righi as $indice => [$tipologia, $durata, $importo, $altriDati]) {
            $modulo = intdiv($indice, 3) + 1;
            $codice = fn(int $colonna) => sprintf('RC%03d%03d', $indice % 3 + 1, $colonna);
            $quadri->proponi($codice(1), $tipologia, $modulo);
            $quadri->proponi($codice(2), $durata, $modulo);
            $quadri->proponi($codice(3), $importo, $modulo);
            $quadri->proponi($codice(4), $altriDati, $modulo);
        }
        foreach ($assimilati as $indice => [$coniuge, $importo, $altriDati]) {
            $modulo = intdiv($indice, 2) + 1;
            $codice = fn(int $colonna) => sprintf('RC%03d%03d', 7 + $indice % 2, $colonna);
            $quadri->proponi($codice(1), $coniuge ?: null, $modulo);
            $quadri->proponi($codice(2), $importo, $modulo);
            $quadri->proponi($codice(3), $altriDati, $modulo);
        }
        $this->proponiRighiPerModulo($quadri, $premi, $mance, $erogazioni);
        $quadri->usaModulo(1);
        $this->proponiGiorni($quadri, $righi, $anno);
        $quadri->proponi('RC010002', $this->somma(Punti::ADDIZIONALE_REGIONALE) ?: null);
        $quadri->proponi('RC010003', $this->somma(Punti::ACCONTO_COMUNALE) ?: null);
        $quadri->proponi('RC010004', $this->somma(Punti::SALDO_COMUNALE) ?: null);
        $quadri->proponi('RC010005', $this->somma(Punti::ACCONTO_COMUNALE_SUCCESSIVO) ?: null);
        $quadri->proponi('RC011001', $this->somma(Punti::LSU_RITENUTE) ?: null);
        $quadri->proponi('RC012001', $this->somma(Punti::LSU_ADDIZIONALE_REGIONALE) ?: null);
        $this->proponiRiduzionePressioneFiscale($quadri, $righi);
        $quadri->proponi('RC015001', $this->somma(Punti::COMPARTO_SICUREZZA_FRUITA) ?: null);
        $quadri->proponi('RC015002', $this->somma(Punti::COMPARTO_SICUREZZA_NON_FRUITA) ?: null);
        $quadri->proponi('RC015003', $this->somma(Punti::COMPARTO_SICUREZZA_SEPARATA) ?: null);
        $quadri->proponi('RC018001', $this->somma(Punti::CANONI_NEOASSUNTI) ?: null);
        CalcoloQuadroRc::proponi($quadri);
        // rigo RC10, colonna 1: comprende l'eccedenza di imposta sostitutiva dei premi (RC4, col. 13) e delle mance (RC16, col. 11)
        $ritenute = $this->somma(Punti::RITENUTE_IRPEF) + $quadri->getImporto('RC004013', 1) + $quadri->getImporto('RC016011', 1);
        $quadri->proponi('RC010001', $ritenute ?: null);
        $quadri->proponi('RN041002', $this->somma(Punti::DETRAZIONI_INCAPIENTI_RIMBORSATE) ?: null);
        $this->proponiPrevidenza($quadri);
    }

    /**
     * Credito IRPEF del 730 dell'anno precedente non rimborsato (rigo
     * RN36, col. 2), crediti di addizionale regionale (RV4, col. 3) e
     * comunale (RV12, col. 3), credito di cedolare secca (LC1, col. 6).
     *
     * @return array{irpef: int, regionale: int, comunale: int, cedolare: int}
     */
    public function getCrediti730(): array
    {
        return ['irpef' => $this->somma(Punti::CREDITO_IRPEF_730), 'regionale' => $this->somma(Punti::CREDITO_REGIONALE_730),
            'comunale' => $this->somma(Punti::CREDITO_COMUNALE_730), 'cedolare' => $this->somma(Punti::CREDITO_CEDOLARE_730)];
    }

    /**
     * Acconti trattenuti dal sostituto con il 730 dell'anno precedente:
     * IRPEF (RN38, col. 6), addizionale comunale (RV11, col. 2), cedolare
     * secca (LC1, col. 8).
     *
     * @return array{irpef: int, comunale: int, cedolare: int}
     */
    public function getAcconti730(): array
    {
        return ['irpef' => $this->somma(Punti::PRIMO_ACCONTO_IRPEF_730, Punti::SECONDO_ACCONTO_IRPEF_730), 'comunale' => $this->somma(Punti::ACCONTO_COMUNALE_730),
            'cedolare' => $this->somma(Punti::PRIMO_ACCONTO_CEDOLARE_730, Punti::SECONDO_ACCONTO_CEDOLARE_730)];
    }

    /**
     * Addizionale comunale sospesa per eventi eccezionali (RV11, col. 5).
     */
    public function getComunaleSospesa(): int
    {
        return $this->somma(Punti::ACCONTO_COMUNALE_SOSPESO, Punti::SALDO_COMUNALE_SOSPESO);
    }

    private function haQuadroRc(QuadriDichiarazione $quadri): bool
    {
        foreach ($quadri->getModuli() as $modulo) {
            if (in_array('RC', $quadri->getQuadriCompilati($modulo), true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Righi da RC1 a RC3 di una certificazione [tipologia, durata, importo,
     * altri dati]: con i redditi prodotti a Campione d'Italia (punti da 761
     * a 775) questi sostituiscono i punti da 1 a 5; con il lavoro sportivo
     * (punti da 781 a 786) questi sostituiscono i punti 1 e 2. Frontalieri
     * (punti 455 e 456) e orfani (punto 457) al lordo della quota esente,
     * il resto dei punti 1, 2 e 3 nei righi ordinari.
     *
     * @param callable(int): int $punto
     * @return array<array{0: int, 1: ?int, 2: int, 3: ?int}>
     */
    private function getRighi(callable $punto): array
    {
        $righi = [];
        $aggiungi = function (int $tipologia, ?int $durata, int $importo, ?int $altriDati = null) use (&$righi): void {
            if ($importo > 0) {
                $righi[] = [$tipologia, $durata, $importo, $altriDati];
            }
        };
        if ($this->isCampione($punto)) {
            $aggiungi(2, 1, $punto(Punti::CAMPIONE_INDETERMINATO), 5);
            $aggiungi(2, 2, $punto(Punti::CAMPIONE_DETERMINATO), 5);
            $aggiungi(1, null, $punto(Punti::CAMPIONE_PENSIONE), 5);
            $aggiungi(7, null, $punto(Punti::CAMPIONE_PENSIONE_ORFANI), 5);
            $aggiungi(2, 1, $punto(Punti::FUORI_CAMPIONE_INDETERMINATO));
            $aggiungi(2, 2, $punto(Punti::FUORI_CAMPIONE_DETERMINATO));
            $aggiungi(1, null, $punto(Punti::FUORI_CAMPIONE_PENSIONE));
            if ($punto(Punti::CAMPIONE_IPPICI) > 0) {
                $this->avvisi[] = 'Quadro RC: compensi ippici prodotti a Campione d\'Italia (punto 767 della Certificazione Unica) non riportati: indicali a mano nei righi RC7 e RC8.';
            }
        } else {
            if ($this->isSportivo($punto)) {
                $aggiungi(8, 1, $punto(Punti::SPORT_DILETTANTI_INDETERMINATO));
                $aggiungi(9, 1, $punto(Punti::SPORT_PROFESSIONISTI_INDETERMINATO));
                $aggiungi(2, 1, $punto(Punti::SPORT_ALTRI_INDETERMINATO));
                $aggiungi(8, 2, $punto(Punti::SPORT_DILETTANTI_DETERMINATO));
                $aggiungi(9, 2, $punto(Punti::SPORT_PROFESSIONISTI_DETERMINATO));
                $aggiungi(2, 2, $punto(Punti::SPORT_ALTRI_DETERMINATO));
            } else {
                foreach ([Punti::INDETERMINATO => [Punti::FRONTALIERI_INDETERMINATO, 1], Punti::DETERMINATO => [Punti::FRONTALIERI_DETERMINATO, 2]] as $reddito => [$frontalieri, $durata]) {
                    $aggiungi(4, $durata, $punto($frontalieri));
                    $aggiungi(2, $durata, $punto($reddito) - max(0, $punto($frontalieri) - CalcoloQuadroRc::ESENTE_FRONTALIERI));
                }
            }
            $aggiungi(7, null, $punto(Punti::PENSIONE_ORFANI));
            $aggiungi(1, null, $punto(Punti::PENSIONE) - max(0, $punto(Punti::PENSIONE_ORFANI) - CalcoloQuadroRc::ESENTE_ORFANI));
        }
        $lsu = $punto(Punti::LSU_QUOTA_ESENTE) + $punto(Punti::LSU_QUOTA_IMPONIBILE);
        if ($lsu > 0) {
            $aggiungi(3, null, $lsu);
            $this->avvisi[] = 'Quadro RC: compensi per lavori socialmente utili (punti 496 e 497 della Certificazione Unica): indica nella colonna 2 del rigo il codice del contratto (1 tempo indeterminato, 2 determinato).';
        }
        return $righi;
    }

    /**
     * Righi RC7 e RC8 di una certificazione [assegno del coniuge, importo,
     * altri dati]: codice 1 per l'attività intramuraria (codice 8 nei punti
     * 751, 753 o 755), 3 per i compensi ippici, 5 per Campione d'Italia.
     *
     * @param callable(int): int $punto
     * @return array<array{0: bool, 1: int, 2: ?int}>
     */
    private function getAssimilati(callable $punto): array
    {
        $assimilati = [];
        $aggiungi = function (bool $coniuge, int $importo, ?int $altriDati = null) use (&$assimilati): void {
            if ($importo > 0) {
                $assimilati[] = [$coniuge, $importo, $altriDati];
            }
        };
        if ($this->isCampione($punto)) {
            $aggiungi(false, $punto(Punti::CAMPIONE_ALTRI_ASSIMILATI), 5);
            $aggiungi(true, $punto(Punti::CAMPIONE_ASSEGNI_CONIUGE), 5);
            $aggiungi(false, $punto(Punti::FUORI_CAMPIONE_ALTRI_ASSIMILATI));
            $aggiungi(true, $punto(Punti::FUORI_CAMPIONE_ASSEGNI_CONIUGE));
        } else {
            $intramuraria = in_array(8, [$punto(Punti::TIPOLOGIA_REDDITUALE), $punto(Punti::TIPOLOGIA_REDDITUALE_2), $punto(Punti::TIPOLOGIA_REDDITUALE_3)], true);
            $aggiungi(false, $punto(Punti::ALTRI_ASSIMILATI), $intramuraria ? 1 : null);
            $aggiungi(true, $punto(Punti::ASSEGNI_CONIUGE));
        }
        $aggiungi(false, $punto(Punti::COMPENSI_IPPICI), 3);
        return $assimilati;
    }

    /**
     * @param callable(int): int $punto
     */
    private function isCampione(callable $punto): bool
    {
        foreach ([Punti::CAMPIONE_INDETERMINATO, Punti::CAMPIONE_DETERMINATO, Punti::CAMPIONE_PENSIONE, Punti::CAMPIONE_PENSIONE_ORFANI, Punti::CAMPIONE_ALTRI_ASSIMILATI,
            Punti::CAMPIONE_ASSEGNI_CONIUGE, Punti::CAMPIONE_IPPICI, Punti::FUORI_CAMPIONE_INDETERMINATO, Punti::FUORI_CAMPIONE_DETERMINATO, Punti::FUORI_CAMPIONE_PENSIONE,
            Punti::FUORI_CAMPIONE_ALTRI_ASSIMILATI, Punti::FUORI_CAMPIONE_ASSEGNI_CONIUGE] as $numero) {
            if ($punto($numero) > 0) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param callable(int): int $punto
     */
    private function isSportivo(callable $punto): bool
    {
        return $punto(Punti::SPORT_DILETTANTI_INDETERMINATO) + $punto(Punti::SPORT_PROFESSIONISTI_INDETERMINATO) + $punto(Punti::SPORT_ALTRI_INDETERMINATO)
                + $punto(Punti::SPORT_DILETTANTI_DETERMINATO) + $punto(Punti::SPORT_PROFESSIONISTI_DETERMINATO) + $punto(Punti::SPORT_ALTRI_DETERMINATO) > 0;
    }

    /**
     * Righi RC4 (un premio per modulo), RC16 e RC17 (una certificazione
     * per modulo); caselle delle opzioni nel primo modulo, come risultano
     * dalle certificazioni, se nessuna è inserita a mano.
     *
     * @param array<int[]> $premi
     * @param array<int[]> $mance
     * @param array<int[]> $erogazioni
     */
    private function proponiRighiPerModulo(QuadriDichiarazione $quadri, array $premi, array $mance, array $erogazioni): void
    {
        foreach ($premi as $indice => $premio) {
            foreach ($premio as $colonna => $importo) {
                $quadri->proponi(sprintf('RC004%03d', $colonna + 1), $importo ?: null, $indice + 1);
            }
        }
        if ((count($premi) > 0) && ($quadri->isManuale('RC004007', 1) || $quadri->isManuale('RC004008', 1) || $quadri->isManuale('RC004009', 1)) === false) {
            $sostitutiva = array_sum(array_column($premi, 2)) > 0;
            $quadri->proponi('RC004008', $sostitutiva ?: null, 1);
            $quadri->proponi('RC004007', ($sostitutiva === false) && (array_sum(array_column($premi, 1)) > 0) ?: null, 1);
            $this->avvisi[] = 'Quadro RC, rigo RC4: premi di risultato con la tassazione applicata dal sostituto (colonna 7 o 8); verifica se conviene l\'altra o se mancano i requisiti (colonna 9).';
        }
        foreach ($mance as $indice => $mancia) {
            foreach ($mancia as $colonna => $importo) {
                $quadri->proponi(sprintf('RC016%03d', $colonna + 1), $importo ?: null, $indice + 1);
            }
        }
        if ((count($mance) > 0) && ($quadri->isManuale('RC016005', 1) || $quadri->isManuale('RC016006', 1) || $quadri->isManuale('RC016007', 1)) === false) {
            $sostitutiva = array_sum(array_column($mance, 2)) > 0;
            $quadri->proponi('RC016006', $sostitutiva ?: null, 1);
            $quadri->proponi('RC016005', ($sostitutiva === false) && (array_sum(array_column($mance, 1)) > 0) ?: null, 1);
        }
        foreach ($erogazioni as $indice => [$base, $figli]) {
            $quadri->proponi('RC017001', $base ?: null, $indice + 1);
            $quadri->proponi('RC017002', $figli ?: null, $indice + 1);
        }
    }

    /**
     * Rigo RC6: giorni di lavoro senza i periodi contemporanei (date dei
     * punti 8 e 9) e senza i giorni del lavoro sportivo (punto 787) se i
     * compensi sportivi non superano 15.000 euro; giorni di pensione.
     *
     * @param array<array{0: int, 1: ?int, 2: int, 3: ?int}> $righi
     */
    private function proponiGiorni(QuadriDichiarazione $quadri, array $righi, int $anno): void
    {
        $periodi = [];
        $senzaDate = 0;
        $conCodicePeriodo = false;
        foreach ($this->certificazioni as [$certificazione, $valori]) {
            $conCodicePeriodo = $conCodicePeriodo || (($valori[Punti::CODICE_PERIODO] ?? 0) > 0);
            if (($valori[Punti::GIORNI_LAVORO] ?? 0) > 0) {
                if ($certificazione->inizioRapporto === null) {
                    $senzaDate++;
                } else {
                    $periodi[] = [$certificazione->inizioRapporto, $certificazione->cessazioneRapporto];
                }
            }
        }
        // rigo RC6, colonna 1: i giorni compresi in periodi contemporanei si contano una volta sola (istruzioni del rigo RC6)
        $sovrapposti = $this->sovrapposti = count($periodi) >= 2 ? Punti::getGiorniSovrapposti($periodi, $anno) : 0;
        if ($sovrapposti > 0) {
            $this->avvisi[] = sprintf('Quadro RC, rigo RC6: tolti %d giorni di lavoro contemporanei dalle date di inizio e cessazione dei rapporti (punti 8 e 9 delle Certificazioni Uniche)%s.', $sovrapposti,
                    $conCodicePeriodo ? '; con il codice del punto 11 i giorni del punto 6 non coincidono con la durata del rapporto: verifica il conteggio' : '');
        }
        if (($senzaDate > 0) && ($senzaDate + count($periodi) >= 2)) {
            $this->avvisi[] = 'Quadro RC, rigo RC6: più Certificazioni Uniche con giorni di lavoro, non tutte con le date del rapporto (punti 8 e 9): i periodi contemporanei non si possono riconoscere, verifica i giorni.';
        }
        $sportivi = $this->somma(Punti::SPORT_DILETTANTI_INDETERMINATO, Punti::SPORT_PROFESSIONISTI_INDETERMINATO, Punti::SPORT_DILETTANTI_DETERMINATO, Punti::SPORT_PROFESSIONISTI_DETERMINATO);
        $giorniSportivi = (($sportivi > 0) && ($sportivi <= CalcoloQuadroRc::ESENTE_SPORTIVI)) ? $this->somma(Punti::SPORT_GIORNI) : 0;
        if ($giorniSportivi > 0) {
            $this->avvisi[] = sprintf('Quadro RC, rigo RC6: tolti %d giorni del lavoro sportivo (punto 787 delle Certificazioni Uniche), compensi sportivi entro 15.000 euro.', $giorniSportivi);
        }
        $lavoro = count(array_filter($righi, fn(array $rigo) => in_array($rigo[0], [2, 3, 4, 8, 9], true))) > 0;
        $pensione = count(array_filter($righi, fn(array $rigo) => in_array($rigo[0], [1, 7], true))) > 0;
        $quadri->proponi('RC006001', $lavoro ? $this->giorni(Punti::GIORNI_LAVORO, $sovrapposti + $giorniSportivi) : null);
        $quadri->proponi('RC006002', $pensione ? $this->giorni(Punti::GIORNI_PENSIONE) : null);
    }

    private function giorni(int $punto, int $daTogliere = 0): ?int
    {
        $totale = $this->somma($punto) - $daTogliere;
        if ($totale > 365) {
            $this->avvisi[] = 'Quadro RC: i giorni delle Certificazioni Uniche (punto ' . $punto . ') superano 365, i periodi contemporanei si contano una volta: verifica il rigo RC6.';
        }
        return $totale > 0 ? min(365, $totale) : null;
    }

    /**
     * Rigo RC14 e somma che non concorre al reddito non spettante (RN41,
     * col. 1): punto 718 con il codice 2, punto 724 vuoto e punto 725
     * compilato.
     *
     * @param array<array{0: int, 1: ?int, 2: int, 3: ?int}> $righi
     */
    private function proponiRiduzionePressioneFiscale(QuadriDichiarazione $quadri, array $righi): void
    {
        $codici = [Punti::CODICE_TRATTAMENTO_INTEGRATIVO => [], Punti::TIPOLOGIA_RIDUZIONE => [], Punti::CODICE_SOMMA_ESENTE => []];
        $docenti = 0;
        $impatriati = 0;
        $sommaEsente = 0.0;
        $nonSpettante = 0.0;
        foreach ($this->certificazioni as [, $valori]) {
            foreach (array_keys($codici) as $punto) {
                if (isset($valori[$punto])) {
                    $codici[$punto][] = (int) $valori[$punto];
                }
            }
            $esclusi = (int) round($valori[Punti::SOMME_ESCLUSE] ?? 0.0);
            $codiceEsclusi = (int) ($valori[Punti::CODICE_SOMME_ESCLUSE] ?? 0);
            $docenti += in_array($codiceEsclusi, [2, 15], true) ? $esclusi : 0;
            $impatriati += in_array($codiceEsclusi, [4, 6, 8, 9, 13, 14, 16, 17], true) ? $esclusi : 0;
            $somma = $valori[Punti::SOMMA_ESENTE] ?? 0.0;
            if ((($valori[Punti::TIPOLOGIA_RIDUZIONE] ?? 0) == 2) && (isset($valori[Punti::CODICE_SOMMA_ESENTE]) === false) && ($somma > 0)) {
                $nonSpettante += $somma;
            } else {
                $sommaEsente += $somma;
            }
        }
        $quadri->proponi('RN041001', (int) round($nonSpettante) ?: null);
        if (count(array_filter($righi, fn(array $rigo) => $rigo[0] === 2)) === 0) {
            return;
        }
        $codice = fn(array $valori) => count($valori) === 0 ? null : (in_array(1, $valori, true) ? 1 : 2);
        $quadri->proponi('RC014001', $codice($codici[Punti::CODICE_TRATTAMENTO_INTEGRATIVO]));
        $quadri->proponi('RC014002', $this->somma(Punti::TRATTAMENTO_INTEGRATIVO) ?: null);
        $quadri->proponi('RC014003', $docenti ?: null);
        $quadri->proponi('RC014004', $impatriati ?: null);
        $tipologia = $codice($codici[Punti::TIPOLOGIA_RIDUZIONE]);
        $quadri->proponi('RC014005', $tipologia);
        if ($tipologia === 1) {
            $quadri->proponi('RC014006', $this->somma(Punti::REDDITI_ART_49) ?: null);
            $quadri->proponi('RC014007', $this->somma(Punti::REDDITI_SPORTIVI) ?: null);
            $quadri->proponi('RC014008', $this->giorni(Punti::GIORNI_RIDUZIONE, $this->sovrapposti));
            $quadri->proponi('RC014009', $codice($codici[Punti::CODICE_SOMMA_ESENTE]) ?? 2);
            $quadri->proponi('RC014010', (int) round($sommaEsente) ?: null);
        }
    }

    /**
     * Righi da RP27 a RP30 dai punti da 411 a 423 (istruzioni del quadro
     * RP, sezione II): codice 1 rigo RP27, 2 rigo RP29, 3 rigo RP28,
     * familiari a carico (punto 421) rigo RP30. Colonna 2 con un solo rigo:
     * il minore tra i contributi non esclusi e 5.164,57 euro meno la colonna
     * 1; con più righi i contributi non esclusi (deduzione nel rigo RP39).
     */
    private function proponiPrevidenza(QuadriDichiarazione $quadri): void
    {
        $righi = [27 => [0, 0], 28 => [0, 0], 29 => [0, 0], 30 => [0, 0]];
        $senzaCodice = false;
        foreach ($this->certificazioni as [, $valori]) {
            $punto = fn(int $numero) => (int) round($valori[$numero] ?? 0.0);
            $familiariEsclusi = $punto(Punti::PREVIDENZA_FAMILIARI_DEDOTTA);
            $familiariNonEsclusi = $punto(Punti::PREVIDENZA_FAMILIARI_NON_DEDOTTA);
            $rigo = match ((int) ($valori[Punti::CODICE_PREVIDENZA] ?? 0)) {
                1 => 27,
                2 => 29,
                3 => 28,
                default => null,
            };
            if ($rigo === null) {
                $senzaCodice = $senzaCodice || ($punto(Punti::PREVIDENZA_DEDOTTA) + $punto(Punti::PREVIDENZA_NON_DEDOTTA) > 0);
                continue;
            }
            $righi[$rigo][0] += $punto(Punti::PREVIDENZA_DEDOTTA) - ($rigo === 29 ? 0 : $familiariEsclusi) + ($rigo === 28 ? $punto(Punti::PRIMA_OCCUPAZIONE_ECCEDENTE) : 0);
            $righi[$rigo][1] += $punto(Punti::PREVIDENZA_NON_DEDOTTA) - ($rigo === 29 ? 0 : $familiariNonEsclusi);
            if (($rigo !== 29) && ($punto(Punti::PREVIDENZA_FAMILIARI) > 0)) {
                $righi[30][0] += $familiariEsclusi;
                $righi[30][1] += $familiariNonEsclusi;
            }
        }
        foreach ($this->previdenzaDiretta as $rigo => $importo) {
            $righi[$rigo][1] += $importo;
        }
        if ($senzaCodice) {
            $this->avvisi[] = 'Quadro RP: contributi di previdenza complementare (punti 412 e 413 delle Certificazioni Uniche) senza il codice del punto 411: indicali a mano nei righi da RP27 a RP30.';
        }
        $compilati = array_filter($righi, fn(array $rigo) => max(0, $rigo[0]) + max(0, $rigo[1]) > 0);
        foreach ($righi as $rigo => [$esclusi, $nonEsclusi]) {
            $esclusi = max(0, $esclusi);
            $nonEsclusi = max(0, $nonEsclusi);
            if (($rigo !== 29) && (count($compilati) === 1)) {
                $nonEsclusi = min($nonEsclusi, max(0, self::LIMITE_PREVIDENZA - $esclusi));
            }
            $quadri->proponi(sprintf('RP%03d001', $rigo), $esclusi ?: null, 1);
            $quadri->proponi(sprintf('RP%03d002', $rigo), $nonEsclusi ?: null, 1);
        }
        if (count($compilati) > 1) {
            $this->avvisi[] = 'Quadro RP: contributi di previdenza complementare in più righi da RP27 a RP30: la colonna 2 riporta i contributi non esclusi, verifica la deduzione nel rigo RP39 (istruzioni, iscrizione a più tipologie di fondi).';
        }
    }
}

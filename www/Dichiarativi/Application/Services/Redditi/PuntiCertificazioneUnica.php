<?php

namespace Dichiarativi\Application\Services\Redditi;

/**
 * Punti della Certificazione Unica 2026 (lavoro dipendente e assimilati)
 * riportati nel quadro RC del modello Redditi PF 2026, con i numeri citati
 * dalle istruzioni (fascicolo 1, quadro RC, sezioni I, II, III e V). Gli
 * importi sono in euro con i centesimi, i giorni e i codici interi.
 */
final class PuntiCertificazioneUnica
{

    public const INDETERMINATO = 1;
    public const DETERMINATO = 2;
    public const PENSIONE = 3;
    public const ALTRI_ASSIMILATI = 4;
    public const ASSEGNI_CONIUGE = 5;
    public const GIORNI_LAVORO = 6;
    public const GIORNI_PENSIONE = 7;
    public const CODICE_PERIODO = 11;
    public const RITENUTE_IRPEF = 21;
    public const ADDIZIONALE_REGIONALE = 22;
    public const ACCONTO_COMUNALE = 26;
    public const SALDO_COMUNALE = 27;
    public const ACCONTO_COMUNALE_SUCCESSIVO = 29;
    public const ACCONTO_COMUNALE_SOSPESO = 33;
    public const SALDO_COMUNALE_SOSPESO = 34;
    public const CREDITO_IRPEF_730 = 64;
    public const CREDITO_REGIONALE_730 = 74;
    public const CREDITO_COMUNALE_730 = 84;
    public const CREDITO_CEDOLARE_730 = 94;
    public const PRIMO_ACCONTO_IRPEF_730 = 121;
    public const SECONDO_ACCONTO_IRPEF_730 = 122;
    public const ACCONTO_COMUNALE_730 = 124;
    public const PRIMO_ACCONTO_CEDOLARE_730 = 126;
    public const SECONDO_ACCONTO_CEDOLARE_730 = 127;
    public const DETRAZIONI_INCAPIENTI_RIMBORSATE = 370;
    public const COMPARTO_SICUREZZA_FRUITA = 384;
    public const COMPARTO_SICUREZZA_NON_FRUITA = 385;
    public const CODICE_TRATTAMENTO_INTEGRATIVO = 390;
    public const TRATTAMENTO_INTEGRATIVO = 391;
    public const CODICE_PREVIDENZA = 411;
    public const PREVIDENZA_DEDOTTA = 412;
    public const PREVIDENZA_NON_DEDOTTA = 413;
    public const PRIMA_OCCUPAZIONE_ECCEDENTE = 417;
    public const PREVIDENZA_FAMILIARI = 421;
    public const PREVIDENZA_FAMILIARI_DEDOTTA = 422;
    public const PREVIDENZA_FAMILIARI_NON_DEDOTTA = 423;
    public const FRONTALIERI_INDETERMINATO = 455;
    public const FRONTALIERI_DETERMINATO = 456;
    public const PENSIONE_ORFANI = 457;
    public const CODICE_SOMME_ESCLUSE = 462;
    public const SOMME_ESCLUSE = 463;
    public const EROGAZIONI_IN_NATURA = 474;
    public const EROGAZIONI_IN_NATURA_FIGLI = 475;
    public const CANONI_NEOASSUNTI = 476;
    public const COMPENSI_IPPICI = 480;
    public const LSU_QUOTA_ESENTE = 496;
    public const LSU_QUOTA_IMPONIBILE = 497;
    public const LSU_RITENUTE = 498;
    public const LSU_ADDIZIONALE_REGIONALE = 499;
    public const COMPARTO_SICUREZZA_SEPARATA = 516;
    public const PREMI_CODICE = 571;
    public const PREMI_SOSTITUTIVA = 572;
    public const PREMI_BENEFIT = 573;
    public const PREMI_RITENUTE = 576;
    public const PREMI_ORDINARIA = 578;
    public const PREMI_BENEFIT_ORDINARIA = 579;
    public const PREMI_CODICE_2 = 591;
    public const PREMI_SOSTITUTIVA_2 = 592;
    public const PREMI_BENEFIT_2 = 593;
    public const PREMI_RITENUTE_2 = 596;
    public const PREMI_ORDINARIA_2 = 598;
    public const PREMI_BENEFIT_ORDINARIA_2 = 599;
    public const MANCE_REDDITO_TURISTICO = 651;
    public const MANCE_SOSTITUTIVA = 652;
    public const MANCE_RITENUTE = 653;
    public const MANCE_ORDINARIA = 655;
    public const TIPOLOGIA_REDDITUALE = 751;
    public const TIPOLOGIA_REDDITUALE_2 = 753;
    public const TIPOLOGIA_REDDITUALE_3 = 755;
    public const TIPOLOGIA_RIDUZIONE = 718;
    public const REDDITI_ART_49 = 719;
    public const REDDITI_SPORTIVI = 720;
    public const GIORNI_RIDUZIONE = 721;
    public const CODICE_SOMMA_ESENTE = 724;
    public const SOMMA_ESENTE = 725;
    public const CAMPIONE_INDETERMINATO = 761;
    public const CAMPIONE_DETERMINATO = 762;
    public const CAMPIONE_PENSIONE = 763;
    public const CAMPIONE_PENSIONE_ORFANI = 764;
    public const CAMPIONE_ALTRI_ASSIMILATI = 765;
    public const CAMPIONE_ASSEGNI_CONIUGE = 766;
    public const CAMPIONE_IPPICI = 767;
    public const FUORI_CAMPIONE_INDETERMINATO = 771;
    public const FUORI_CAMPIONE_DETERMINATO = 772;
    public const FUORI_CAMPIONE_PENSIONE = 773;
    public const FUORI_CAMPIONE_ALTRI_ASSIMILATI = 774;
    public const FUORI_CAMPIONE_ASSEGNI_CONIUGE = 775;
    public const SPORT_DILETTANTI_INDETERMINATO = 781;
    public const SPORT_PROFESSIONISTI_INDETERMINATO = 782;
    public const SPORT_ALTRI_INDETERMINATO = 783;
    public const SPORT_DILETTANTI_DETERMINATO = 784;
    public const SPORT_PROFESSIONISTI_DETERMINATO = 785;
    public const SPORT_ALTRI_DETERMINATO = 786;
    public const SPORT_GIORNI = 787;

    /** Punti con giorni o codici (interi) */
    private const INTERI = [self::GIORNI_LAVORO, self::GIORNI_PENSIONE, self::CODICE_PERIODO, self::CODICE_TRATTAMENTO_INTEGRATIVO, self::TIPOLOGIA_RIDUZIONE, self::GIORNI_RIDUZIONE, self::CODICE_SOMMA_ESENTE,
        self::CODICE_PREVIDENZA, self::CODICE_SOMME_ESCLUSE, self::PREMI_CODICE, self::PREMI_CODICE_2, self::TIPOLOGIA_REDDITUALE, self::TIPOLOGIA_REDDITUALE_2, self::TIPOLOGIA_REDDITUALE_3, self::SPORT_GIORNI];

    /** Sezioni sempre aperte nel form (le altre si aprono se compilate) */
    public const SEZIONI_PRINCIPALI = ['Redditi', 'Ritenute e addizionali', 'Riduzione della pressione fiscale'];

    /** Valori ammessi dei punti con un codice */
    private const CODICI = [
        self::CODICE_PERIODO => [1, 2, 3, 4],
        self::CODICE_TRATTAMENTO_INTEGRATIVO => [1, 2],
        self::TIPOLOGIA_RIDUZIONE => [1, 2],
        self::CODICE_SOMMA_ESENTE => [1, 2],
        self::CODICE_PREVIDENZA => [1, 2, 3],
        self::CODICE_SOMME_ESCLUSE => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17],
        self::PREMI_CODICE => [1, 2, 3],
        self::PREMI_CODICE_2 => [1, 2, 3],
    ];

    /**
     * Punti per sezione del form, nell'ordine della certificazione.
     *
     * @return array<string, array<int, string>>
     */
    public static function getSezioni(): array
    {
        return [
            'Redditi' => [
                self::INDETERMINATO => 'Lavoro dipendente e assimilati a tempo indeterminato',
                self::DETERMINATO => 'Lavoro dipendente e assimilati a tempo determinato',
                self::PENSIONE => 'Redditi di pensione',
                self::ALTRI_ASSIMILATI => 'Altri redditi assimilati',
                self::ASSEGNI_CONIUGE => 'Assegni periodici corrisposti dal coniuge',
                self::GIORNI_LAVORO => 'Giorni di lavoro dipendente',
                self::GIORNI_PENSIONE => 'Giorni di pensione',
                self::CODICE_PERIODO => 'Periodo di lavoro, codice (1 rapporto ripreso, 2-4 giorni diversi dalla durata)',
            ],
            'Ritenute e addizionali' => [
                self::RITENUTE_IRPEF => 'Ritenute IRPEF',
                self::ADDIZIONALE_REGIONALE => 'Addizionale regionale all\'IRPEF',
                self::ACCONTO_COMUNALE => 'Addizionale comunale, acconto dell\'anno',
                self::SALDO_COMUNALE => 'Addizionale comunale, saldo dell\'anno',
                self::ACCONTO_COMUNALE_SUCCESSIVO => 'Addizionale comunale, acconto dell\'anno successivo',
                self::ACCONTO_COMUNALE_SOSPESO => 'Addizionale comunale, acconto sospeso (eventi eccezionali)',
                self::SALDO_COMUNALE_SOSPESO => 'Addizionale comunale, saldo sospeso (eventi eccezionali)',
            ],
            'Assistenza fiscale 730 dell\'anno precedente' => [
                self::CREDITO_IRPEF_730 => 'Credito IRPEF non rimborsato',
                self::CREDITO_REGIONALE_730 => 'Credito di addizionale regionale non rimborsato',
                self::CREDITO_COMUNALE_730 => 'Credito di addizionale comunale non rimborsato',
                self::CREDITO_CEDOLARE_730 => 'Credito di cedolare secca non rimborsato',
                self::PRIMO_ACCONTO_IRPEF_730 => 'Primo acconto IRPEF trattenuto',
                self::SECONDO_ACCONTO_IRPEF_730 => 'Secondo o unico acconto IRPEF trattenuto',
                self::ACCONTO_COMUNALE_730 => 'Acconto di addizionale comunale trattenuto',
                self::PRIMO_ACCONTO_CEDOLARE_730 => 'Primo acconto di cedolare secca trattenuto',
                self::SECONDO_ACCONTO_CEDOLARE_730 => 'Secondo o unico acconto di cedolare secca trattenuto',
            ],
            'Detrazioni' => [
                self::DETRAZIONI_INCAPIENTI_RIMBORSATE => 'Detrazioni per canoni di locazione rimborsate agli incapienti',
                self::COMPARTO_SICUREZZA_FRUITA => 'Comparto sicurezza e difesa, detrazione fruita',
                self::COMPARTO_SICUREZZA_NON_FRUITA => 'Comparto sicurezza e difesa, detrazione non fruita',
                self::COMPARTO_SICUREZZA_SEPARATA => 'Comparto sicurezza e difesa, detrazione fruita a tassazione separata',
            ],
            'Riduzione della pressione fiscale' => [
                self::CODICE_TRATTAMENTO_INTEGRATIVO => 'Trattamento integrativo, codice (1 erogato, 2 non erogato)',
                self::TRATTAMENTO_INTEGRATIVO => 'Trattamento integrativo erogato',
                self::TIPOLOGIA_RIDUZIONE => 'Tipologia (1 con redditi dell\'art. 49 Tuir, 2 senza)',
                self::REDDITI_ART_49 => 'Redditi di lavoro dipendente (art. 49 Tuir)',
                self::REDDITI_SPORTIVI => 'Redditi di lavoro sportivo dilettantistico',
                self::GIORNI_RIDUZIONE => 'Giorni di lavoro dipendente',
                self::CODICE_SOMMA_ESENTE => 'Somma che non concorre al reddito, codice (1 erogata, 2 non erogata)',
                self::SOMMA_ESENTE => 'Somma che non concorre al reddito erogata',
            ],
            'Previdenza complementare' => [
                self::CODICE_PREVIDENZA => 'Codice (1 ordinaria, 2 fondi in squilibrio, 3 prima occupazione)',
                self::PREVIDENZA_DEDOTTA => 'Contributi esclusi dai redditi',
                self::PREVIDENZA_NON_DEDOTTA => 'Contributi non esclusi dai redditi',
                self::PRIMA_OCCUPAZIONE_ECCEDENTE => 'Prima occupazione, contributi dedotti oltre 5.164,57 euro',
                self::PREVIDENZA_FAMILIARI => 'Familiari a carico, contributi versati',
                self::PREVIDENZA_FAMILIARI_DEDOTTA => 'Familiari a carico, contributi esclusi dai redditi',
                self::PREVIDENZA_FAMILIARI_NON_DEDOTTA => 'Familiari a carico, contributi non esclusi dai redditi',
            ],
            'Particolari tipologie di reddito' => [
                self::FRONTALIERI_INDETERMINATO => 'Frontalieri, tempo indeterminato (lordo della quota esente)',
                self::FRONTALIERI_DETERMINATO => 'Frontalieri, tempo determinato (lordo della quota esente)',
                self::PENSIONE_ORFANI => 'Pensioni degli orfani (lordo della quota esente)',
                self::CODICE_SOMME_ESCLUSE => 'Somme escluse dal reddito, codice (2 e 15 docenti e ricercatori, 4, 6, 8, 9, 13, 14, 16 e 17 impatriati)',
                self::SOMME_ESCLUSE => 'Somme escluse dal reddito',
                self::COMPENSI_IPPICI => 'Compensi degli addetti alle corse ippiche (lordo della quota esente)',
                self::LSU_QUOTA_ESENTE => 'Lavori socialmente utili, quota esente',
                self::LSU_QUOTA_IMPONIBILE => 'Lavori socialmente utili, quota imponibile',
                self::LSU_RITENUTE => 'Lavori socialmente utili, ritenute IRPEF',
                self::LSU_ADDIZIONALE_REGIONALE => 'Lavori socialmente utili, addizionale regionale',
                self::TIPOLOGIA_REDDITUALE => 'Particolari tipologie reddituali, codice (8 attività intramuraria)',
                self::TIPOLOGIA_REDDITUALE_2 => 'Particolari tipologie reddituali, secondo codice',
                self::TIPOLOGIA_REDDITUALE_3 => 'Particolari tipologie reddituali, terzo codice',
            ],
            'Erogazioni in natura e welfare' => [
                self::EROGAZIONI_IN_NATURA => 'Erogazioni in natura (limite di 1.000 euro)',
                self::EROGAZIONI_IN_NATURA_FIGLI => 'Erogazioni in natura con figli a carico (limite di 2.000 euro)',
                self::CANONI_NEOASSUNTI => 'Canoni e manutenzione dei fabbricati dei neoassunti',
            ],
            'Premi di risultato' => [
                self::PREMI_CODICE => 'Codice (1, 2 o 3)',
                self::PREMI_SOSTITUTIVA => 'Premi assoggettati a imposta sostitutiva',
                self::PREMI_BENEFIT => 'Benefit',
                self::PREMI_RITENUTE => 'Imposta sostitutiva',
                self::PREMI_ORDINARIA => 'Premi assoggettati a tassazione ordinaria',
                self::PREMI_BENEFIT_ORDINARIA => 'Benefit assoggettati a tassazione ordinaria',
                self::PREMI_CODICE_2 => 'Secondo premio, codice (1, 2 o 3)',
                self::PREMI_SOSTITUTIVA_2 => 'Secondo premio, assoggettato a imposta sostitutiva',
                self::PREMI_BENEFIT_2 => 'Secondo premio, benefit',
                self::PREMI_RITENUTE_2 => 'Secondo premio, imposta sostitutiva',
                self::PREMI_ORDINARIA_2 => 'Secondo premio, assoggettato a tassazione ordinaria',
                self::PREMI_BENEFIT_ORDINARIA_2 => 'Secondo premio, benefit assoggettati a tassazione ordinaria',
            ],
            'Mance del settore turistico-alberghiero' => [
                self::MANCE_REDDITO_TURISTICO => 'Redditi del settore turistico-alberghiero e della ristorazione',
                self::MANCE_SOSTITUTIVA => 'Mance assoggettate a imposta sostitutiva',
                self::MANCE_RITENUTE => 'Imposta sostitutiva',
                self::MANCE_ORDINARIA => 'Mance assoggettate a tassazione ordinaria',
            ],
            'Redditi prodotti in euro a Campione d\'Italia' => [
                self::CAMPIONE_INDETERMINATO => 'Lavoro a tempo indeterminato (lordo dell\'abbattimento)',
                self::CAMPIONE_DETERMINATO => 'Lavoro a tempo determinato (lordo dell\'abbattimento)',
                self::CAMPIONE_PENSIONE => 'Pensione (lordo dell\'abbattimento)',
                self::CAMPIONE_PENSIONE_ORFANI => 'Pensione degli orfani (lordo dell\'abbattimento)',
                self::CAMPIONE_ALTRI_ASSIMILATI => 'Altri redditi assimilati (lordo dell\'abbattimento)',
                self::CAMPIONE_ASSEGNI_CONIUGE => 'Assegni periodici del coniuge (lordo dell\'abbattimento)',
                self::CAMPIONE_IPPICI => 'Compensi degli addetti alle corse ippiche (lordo dell\'abbattimento)',
                self::FUORI_CAMPIONE_INDETERMINATO => 'Fuori Campione, lavoro a tempo indeterminato',
                self::FUORI_CAMPIONE_DETERMINATO => 'Fuori Campione, lavoro a tempo determinato',
                self::FUORI_CAMPIONE_PENSIONE => 'Fuori Campione, pensione',
                self::FUORI_CAMPIONE_ALTRI_ASSIMILATI => 'Fuori Campione, altri redditi assimilati',
                self::FUORI_CAMPIONE_ASSEGNI_CONIUGE => 'Fuori Campione, assegni periodici del coniuge',
            ],
            'Lavoro sportivo' => [
                self::SPORT_DILETTANTI_INDETERMINATO => 'Dilettanti, tempo indeterminato (lordo della franchigia)',
                self::SPORT_PROFESSIONISTI_INDETERMINATO => 'Professionisti under 23, tempo indeterminato (lordo della franchigia)',
                self::SPORT_ALTRI_INDETERMINATO => 'Altri redditi del punto 1',
                self::SPORT_DILETTANTI_DETERMINATO => 'Dilettanti, tempo determinato (lordo della franchigia)',
                self::SPORT_PROFESSIONISTI_DETERMINATO => 'Professionisti under 23, tempo determinato (lordo della franchigia)',
                self::SPORT_ALTRI_DETERMINATO => 'Altri redditi del punto 2',
                self::SPORT_GIORNI => 'Giorni del lavoro sportivo',
            ],
        ];
    }

    /**
     * @return int[]
     */
    public static function getPunti(): array
    {
        $punti = [];
        foreach (self::getSezioni() as $sezione) {
            array_push($punti, ...array_keys($sezione));
        }
        return $punti;
    }

    public static function isIntero(int $punto): bool
    {
        return in_array($punto, self::INTERI, true);
    }

    /**
     * Valore inserito nel form ("1.234,56", "1234.56", "365"): null se
     * vuoto, false se non valido.
     */
    public static function leggi(int $punto, mixed $testo): float|false|null
    {
        if (is_string($testo) === false) {
            return null;
        }
        $testo = str_replace(' ', '', trim($testo));
        if ($testo === '') {
            return null;
        }
        if (str_contains($testo, ',')) {
            $testo = str_replace(',', '.', str_replace('.', '', $testo));
        }
        if ((is_numeric($testo) === false) || ((float) $testo < 0)) {
            return false;
        }
        $valore = (float) $testo;
        if (self::isIntero($punto) && (floor($valore) !== $valore)) {
            return false;
        }
        if (in_array($punto, [self::GIORNI_LAVORO, self::GIORNI_PENSIONE, self::GIORNI_RIDUZIONE, self::SPORT_GIORNI], true) && ($valore > 365)) {
            return false;
        }
        if (isset(self::CODICI[$punto]) && (in_array((int) $valore, self::CODICI[$punto], true) === false)) {
            return false;
        }
        return round($valore, 2);
    }

    /**
     * Giorni contati più volte nei periodi di lavoro contemporanei
     * dell'anno (somma delle durate meno la durata dell'unione): da togliere
     * dalla somma dei giorni del punto 6 nel rigo RC6, colonna 1. Periodo
     * senza cessazione: fino al 31 dicembre; inizio negli anni precedenti:
     * dal 1° gennaio.
     *
     * @param array<array{0: \DateTimeInterface, 1: ?\DateTimeInterface}> $periodi inizio e cessazione
     */
    public static function getGiorniSovrapposti(array $periodi, int $anno): int
    {
        $primo = new \DateTimeImmutable($anno . '-01-01');
        $ultimo = new \DateTimeImmutable($anno . '-12-31');
        $intervalli = [];
        foreach ($periodi as [$inizio, $cessazione]) {
            $da = max($primo, \DateTimeImmutable::createFromInterface($inizio)->setTime(0, 0));
            $a = min($ultimo, $cessazione === null ? $ultimo : \DateTimeImmutable::createFromInterface($cessazione)->setTime(0, 0));
            if ($da <= $a) {
                $intervalli[] = [$da, $a];
            }
        }
        $durata = fn(\DateTimeImmutable $da, \DateTimeImmutable $a): int => $da->diff($a)->days + 1;
        $somma = array_sum(array_map(fn(array $intervallo) => $durata(...$intervallo), $intervalli));
        usort($intervalli, fn(array $x, array $y) => $x[0] <=> $y[0]);
        $unione = 0;
        $corrente = null;
        foreach ($intervalli as [$da, $a]) {
            if (($corrente !== null) && ($da <= $corrente[1]->modify('+1 day'))) {
                $corrente[1] = max($corrente[1], $a);
                continue;
            }
            if ($corrente !== null) {
                $unione += $durata(...$corrente);
            }
            $corrente = [$da, $a];
        }
        if ($corrente !== null) {
            $unione += $durata(...$corrente);
        }
        return $somma - $unione;
    }
}

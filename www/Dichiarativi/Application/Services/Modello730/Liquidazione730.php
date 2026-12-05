<?php

namespace Dichiarativi\Application\Services\Modello730;

use Dichiarativi\Application\Entities\Dichiarazione;
use Dichiarativi\Application\Services\QuadriDichiarazione;
use Dichiarativi\Application\Services\Redditi\VersamentiRedditi;
use SismaFramework\Orm\HelperClasses\DataMapper;

/**
 * Prospetto di liquidazione (modello 730-3) dai risultati del Redditi PF
 * calcolato con il motore di calcolo, secondo la circolare per la
 * liquidazione e il controllo del mod. 730/2026 (Allegato C del
 * provvedimento del 27 febbraio 2026), par. 19:
 *
 * - righi da 1 a 83: redditi, imposta lorda, detrazioni e crediti, imposta
 *   netta, rigo differenza, eccedenze e acconti, addizionali e cedolare
 *   secca dai righi RN, RV e LC del PF;
 * - righi da 91 a 101 (par. 19.26): per ogni imposta l'importo a debito o a
 *   credito; fino a 12 euro non si versa (colonna 6) e non si rimborsa
 *   (colonna 2), oltre si trattiene (colonna 7) o è a credito (colonna 3).
 *   Il credito va prima in compensazione con l'F24 fino all'importo del
 *   quadro I (colonna 4), il resto è rimborsato dal sostituto (colonna 5);
 *   acconti IRPEF e di cedolare secca 2026 (righi RN62 e LC2 del PF) e
 *   acconto dell'addizionale comunale; codice della regione e codice
 *   catastale del comune del domicilio fiscale nella colonna 1;
 * - imposte sostitutive dei premi di risultato (rigo 98) e delle mance (rigo
 *   311), da versare con l'F24 se a debito;
 * - righi da 501 a 545: crediti da utilizzare in compensazione con l'F24.
 *
 * I righi del coniuge (da 111 a 121 nella stampa) sono quelli della sua
 * dichiarazione 730, collegata a quella del dichiarante.
 *
 * Nel 730 integrativo con il codice 1 (circolare, cap. 21 e par. 19.26.19)
 * il 730-3 si ricalcola tutto salvo gli acconti 2026 (righi 94, 95, 97, 100
 * e 101, dal 730-3 originario); il credito in compensazione tiene conto dei
 * crediti rimborsati e usati con l'F24 dopo il 730 originario (righi F9 e
 * F10), i crediti non vanno d'ufficio a pagare le imposte sostitutive e,
 * invece dei righi da 161 a 164, il confronto con il 730-3 originario dà
 * per imposta gli importi da rimborsare (righi da 171 a 179).
 */
final class Liquidazione730
{

    public const SOGLIA = 12;

    /** Righi del 730-3 dai righi del Redditi PF: rigo => codici (con il segno "-" per quelli da sottrarre) */
    private const RIGHI = [
        1 => ['RA023011'], 2 => ['RA023012'], 3 => ['RB010013'], 4 => ['RC005006', 'RC009002'],
        6 => ['RB010014', 'RB010015', 'RB010016', 'RL010007', 'RL010008'], 7 => ['RB010019'],
        11 => ['RN001005'], 12 => ['RN002001'], 13 => ['RN003001'], 14 => ['RN004001'], 16 => ['RN005001'],
        21 => ['RN006001'], 22 => ['RN006002'], 24 => ['RN006004'], 25 => ['RN007001'], 26 => ['RN007002'], 27 => ['RN007004'],
        28 => ['RN013001', 'RN023001'], 29 => ['RN014001'], 31 => ['RN016001'], 34 => ['RN007005'], 37 => ['RN012003'],
        38 => ['RN017002'], 39 => ['RN017001'],
        41 => ['RN024001'], 42 => ['RN024002'], 43 => ['RN024003'], 44 => ['RN024004'], 45 => ['RN024005'], 46 => ['RN024006'], 47 => ['RN024007'],
        48 => ['RN022001', 'RN025001'], 50 => ['RN026001'], 51 => ['RN027001'], 52 => ['RN028001'], 53 => ['RN029002'],
        54 => ['RN030003'], 55 => ['RN030006'], 56 => ['RN030008'],
        57 => ['RN032001', 'RN032002', 'RN032005', 'RN032008', 'RN032010', 'RN032011', 'RN032012', 'RN032015', 'RN032016', 'RN032017', 'RN032018', 'RN032019', 'RN032020', 'RN032021'],
        58 => ['RN031002'], 59 => ['RN033004'], 60 => ['RN034001'], 61 => ['RN036002', '-RN037001'], 62 => ['RN038006'], 64 => ['RN041002'],
        65 => ['RN044001'], 66 => ['RN044002'], 67 => ['RN044003'], 68 => ['RN043001'], 69 => ['RN043002'], 70 => ['RN043003'],
        71 => ['RV001001'], 72 => ['RV002002'], 73 => ['RV003003'], 74 => ['RV004003', '-RV005001'], 75 => ['RV010002'], 76 => ['RV011006'],
        77 => ['RV012003', '-RV013001'], 78 => ['RV017005'], 79 => ['RV017006'],
        80 => ['LC001001'], 81 => ['LC001005'], 82 => ['LC001006', '-LC001007'], 83 => ['LC001008'],
        137 => ['RN001001'], 147 => ['RN050002'], 148 => ['RN050001'],
    ];

    public function __construct(private DataMapper $dataMapper = new DataMapper())
    {

    }

    /** Righi del 730 integrativo da rimborsare: rigo => [rigo dell'imposta nel 730-3, rigo dei crediti per l'F24, imposta] */
    public const RIGHI_INTEGRATIVO = [171 => [91, 501, 'IRPEF'], 172 => [92, 502, 'addizionale regionale'], 173 => [93, 503, 'addizionale comunale'],
        174 => [96, 505, 'acconto del 20% sulla tassazione separata'], 175 => [98, 506, 'imposta sostitutiva sui premi di risultato'], 176 => [99, 504, 'cedolare secca']];

    /** Acconti 2026 del 730 integrativo con il codice 1 riportati dal 730-3 originario: rigo => colonne */
    private const ACCONTI_ORIGINARI = [94 => [7], 95 => [7], 97 => [1, 7], 100 => [7], 101 => [7]];

    /** Righi delle imposte sostitutive del dichiarante (da 301 a 322) confrontati nel 730 integrativo (circolare, par. 21.2.2) */
    private const SOSTITUTIVE_INTEGRATIVO = [301 => 'cripto-attività', 304 => 'IVIE', 307 => 'IVAFE', 310 => 'redditi di capitale di fonte estera',
        311 => 'mance', 312 => 'premi di risultato del quadro T', 313 => 'plusvalenze del quadro T', 314 => 'bonus e stock option', 315 => 'noleggio occasionale di imbarcazioni',
        316 => 'redditi dei lavoratori impatriati', 317 => 'lezioni private', 320 => 'frontalieri', 321 => 'plusvalenze e redditi diversi', 322 => 'cripto-attività del quadro T'];

    /**
     * @param QuadriDichiarazione|null $originale 730 originario del 730 integrativo con il codice 1
     */
    public function proponi(Dichiarazione $dichiarazione, QuadriDichiarazione $redditi, QuadriDichiarazione $quadri, ?QuadriDichiarazione $originale = null): void
    {
        $pf = fn(string $codice) => $redditi->haCampo(ltrim($codice, '-')) ? $redditi->getImporto(ltrim($codice, '-'), 1) * (str_starts_with($codice, '-') ? -1 : 1) : 0;
        $rigo = fn(int $numero, int $colonna = 1) => $quadri->getImporto(sprintf('PL%03d%03d', $numero, $colonna), 1);
        // le colonne che lo schema non prevede per il rigo (es. l'imposta dovuta del rigo 310) non sono nel catalogo
        $proponi = function (int $numero, int $colonna, int|string|null $valore) use ($quadri): void {
            $codice = sprintf('PL%03d%03d', $numero, $colonna);
            if ($quadri->haCampo($codice)) {
                $quadri->proponi($codice, (($valore === 0) || ($valore === '')) ? null : $valore, 1);
            }
        };
        foreach (self::RIGHI as $numero => $codici) {
            $proponi($numero, 1, array_sum(array_map($pf, $codici)));
        }
        $proponi(6, 3, $pf('RB010014') + $pf('RL010007'));
        $proponi(6, 4, $pf('RB010015'));
        $proponi(6, 5, $pf('RB010016') + $pf('RL010008'));
        // detrazioni della sezione III-C del quadro RP (rigo RN15) per voce: arredo, giovani coppie, IVA, il resto (pace contributiva e colonnine)
        $arredo = (int) round(0.5 * ($redditi->getImporto('RP057003', 1) + $redditi->getImporto('RP057006', 1)));
        $giovani = (int) round(0.5 * $redditi->getImporto('RP058003', 1));
        $iva = (int) round(0.5 * $redditi->getImporto('RP059003', 1));
        $proponi(30, 1, $arredo);
        $proponi(32, 1, $giovani);
        $proponi(33, 1, $iva);
        $proponi(40, 1, max(0, $pf('RN015001') - $arredo - $giovani - $iva));
        // redditi diversi dai precedenti: il reddito complessivo meno i redditi dei righi da 1 a 4 e dell'abitazione principale (rigo 7)
        // redditi del quadro M con l'opzione per la tassazione ordinaria (rigo 8): reddito e casella dell'opzione per rigo del PF
        $ordinaria = 0;
        foreach ($redditi->getModuli() as $modulo) {
            foreach (['RM001003' => 'RM001007', 'RM002003' => 'RM002005', 'RM003003' => 'RM003004', 'RM004001' => 'RM004002', 'RM005003' => 'RM005006', 'RM031003' => 'RM031007', 'RM037001' => 'RM037006'] as $reddito => $opzione) {
                $ordinaria += $redditi->get($opzione, $modulo) !== null ? $redditi->getImporto($reddito, $modulo) : 0;
            }
        }
        $proponi(8, 1, $ordinaria);
        $proponi(5, 1, max(0, $rigo(11) - $rigo(1) - $rigo(2) - $rigo(3) - $rigo(4) - $rigo(7) - $ordinaria));
        $this->proponiCreditoEstero($redditi, $quadri);
        // acconto IRPEF 2026: reddito complessivo e rigo differenza ricalcolati (righi 138 e 139) nei casi particolari del rigo RN61
        if ($redditi->get('RN061001', 1) !== null) {
            $proponi(138, 1, $pf('RN061002'));
            $proponi(139, 1, $pf('RN061004'));
        }

        // liquidazione delle imposte (par. 19.26)
        $soggetto = $dichiarazione->soggetto;
        $anno = $dichiarazione->anno;
        $irpef = $rigo(60) - $rigo(61) - $rigo(62) + $rigo(64) - $rigo(69) + $rigo(70) - $rigo(66) + $rigo(67);
        $regionale = $rigo(72) - $rigo(73) - $rigo(74);
        $comunale = $rigo(75) - $rigo(76) - $rigo(77);
        $cedolare = $pf('LC001012') - $pf('LC001013');
        $crediti = [];
        foreach ([91 => $irpef, 92 => $regionale, 93 => $comunale, 99 => $cedolare] as $numero => $importo) {
            $this->esito($quadri, $numero, $importo);
            if ($importo < -self::SOGLIA) {
                $crediti[$numero] = -$importo;
            }
        }
        $regione = VersamentiRedditi::getCodiceRegioneDomicilio($this->dataMapper, $soggetto, new \DateTimeImmutable($anno . '-01-01'));
        $comune = VersamentiRedditi::getDomicilio($this->dataMapper, $soggetto, new \DateTimeImmutable($anno . '-01-01'));
        $comuneAcconto = VersamentiRedditi::getDomicilio($this->dataMapper, $soggetto, new \DateTimeImmutable(($anno + 1) . '-01-01')) ?? $comune;
        $proponi(92, 1, ($regionale !== 0) && ($regione !== null) ? (string) $regione : null);
        $proponi(93, 1, $comunale !== 0 ? $comune?->codiceCatastale : null);
        // acconti IRPEF 2026 dal rigo differenza (nella congiunta li ricalcola la proposta con il coniuge: proponiAcconti)
        self::proponiAcconti($quadri, null, $originale);
        // acconto dell'addizionale comunale 2026: rigo 78 meno rigo 79, dovuto oltre 12 euro (circolare, par. 19.26.11), ridotto con il rigo F6
        $accontoComunale = max(0, $rigo(78) - $rigo(79));
        $accontoComunale = self::riduci($quadri, 3, $accontoComunale > self::SOGLIA ? $accontoComunale : 0);
        $proponi(97, 1, $accontoComunale > 0 ? $comuneAcconto?->codiceCatastale : null);
        $proponi(97, 7, $accontoComunale);
        // acconto della cedolare secca 2026 (rigo LC2 del PF), ridotto con il rigo F6 colonne 5 e 6
        $cedolareAcconto = $pf('LC002001') + $pf('LC002002');
        $ridotto = self::riduci($quadri, 5, $cedolareAcconto);
        [$primaCedolare, $secondaCedolare] = $ridotto === $cedolareAcconto ? [$pf('LC002001'), $pf('LC002002')] : self::rate($ridotto);
        $proponi(100, 7, $primaCedolare);
        $proponi(101, 7, $secondaCedolare);
        self::accontiOriginari($quadri, $originale);
        // imposta sostitutiva dei premi di risultato (trattenuta dal sostituto) e delle mance (da versare con l'F24)
        $premi = $pf('RX005001');
        $proponi(98, $premi > self::SOGLIA ? 7 : 6, $premi);
        // acconto del 20 per cento sui redditi a tassazione separata dei righi da M1 a M7 (rigo RM21 del PF; circolare, par. 19.51.3)
        $separata = $pf('RM021003');
        $proponi(96, $separata > self::SOGLIA ? 7 : 6, $separata);
        $debitiSostitutive = $this->proponiSostitutive($redditi, $quadri, $proponi, $originale !== null);

        // credito: compensazione con l'F24 fino all'importo del quadro I (tutto con la casella), il resto rimborsato dal sostituto
        $compensazione = $quadri->get('QI001002', 1) !== null ? array_sum($crediti) : $quadri->getImporto('QI001001', 1);
        $ripartiti = $originale === null ? self::ripartisci($crediti, $compensazione) : self::ripartisciIntegrativo($quadri, $crediti, min($compensazione, array_sum($crediti)));
        $totaleF24 = 0;
        foreach ($crediti as $numero => $credito) {
            $f24 = $ripartiti[$numero];
            $totaleF24 += $f24;
            $proponi($numero, 4, $f24);
            $proponi($numero, 5, $credito - $f24);
            $proponi(match ($numero) {
                91 => 501,
                92 => 502,
                93 => 503,
                99 => 504,
            }, 4, $f24);
        }
        $proponi(502, 3, ($quadri->getImporto('PL502004', 1) > 0) && ($regione !== null) ? (string) $regione : null);
        $proponi(503, 3, $quadri->getImporto('PL503004', 1) > 0 ? $comune?->codiceCatastale : null);
        $proponi(545, 4, $totaleF24 + $quadri->getImporto('PL507004', 1) + $quadri->getImporto('PL510004', 1) + $quadri->getImporto('PL513004', 1)
                + $quadri->getImporto('PL516004', 1) + $quadri->getImporto('PL517004', 1) + $quadri->getImporto('PL520004', 1) + $quadri->getImporto('PL521004', 1)
                + $quadri->getImporto('PL522004', 1) + $quadri->getImporto('PL523004', 1) + $quadri->getImporto('PL527004', 1));
        $proponi(545, 6, $debitiSostitutive);
        // senza sostituto: acconti compensati internamente con i crediti (righi da 141 a 143, par. 18.8.4; nella congiunta li ricalcola la proposta)
        self::proponiCompensati($quadri, null, $dichiarazione->senzaSostituto && ($originale === null));
    }

    /**
     * Credito in compensazione con l'F24 per imposta, nell'ordine dei righi
     * fino all'importo da compensare.
     *
     * @param array<int, int> $crediti rigo => credito oltre 12 euro
     * @return array<int, int> rigo => credito in compensazione
     */
    private static function ripartisci(array $crediti, int $compensazione): array
    {
        $ripartiti = [];
        foreach ($crediti as $numero => $credito) {
            $ripartiti[$numero] = min($credito, $compensazione);
            $compensazione -= $ripartiti[$numero];
        }
        return $ripartiti;
    }

    /**
     * Credito in compensazione del 730 integrativo (circolare, par.
     * 19.26.19, "Dichiarazione integrativa"): il credito già usato con l'F24
     * (rigo F10) resta in compensazione; il credito da compensare meno quello
     * già usato si aggiunge, imposta per imposta, fino al credito che resta
     * tolti quello rimborsato (rigo F9) e quello già usato.
     *
     * @param array<int, int> $crediti rigo => credito oltre 12 euro
     * @return array<int, int> rigo => credito in compensazione
     */
    private static function ripartisciIntegrativo(QuadriDichiarazione $quadri, array $crediti, int $compensazione): array
    {
        $colonne = [91 => 1, 92 => 2, 93 => 3, 99 => 4];
        $usato = fn(int $numero) => $quadri->getImporto(sprintf('QF010%03d', $colonne[$numero]), 1);
        $residuo = max(0, $compensazione - array_sum(array_map($usato, array_keys($colonne))));
        $ripartiti = [];
        foreach ($crediti as $numero => $credito) {
            $rimborsato = $quadri->getImporto(sprintf('QF009%03d', $colonne[$numero]), 1);
            $incremento = min(max(0, $credito - $rimborsato - $usato($numero)), $residuo);
            $residuo -= $incremento;
            $ripartiti[$numero] = min($credito, $usato($numero) + $incremento);
        }
        return $ripartiti;
    }

    /**
     * Acconti 2026 del 730 integrativo con il codice 1: quelli del 730-3
     * originario (circolare, par. 21.2).
     */
    private static function accontiOriginari(QuadriDichiarazione $quadri, ?QuadriDichiarazione $originale): void
    {
        if ($originale === null) {
            return;
        }
        foreach (self::ACCONTI_ORIGINARI as $rigo => $colonne) {
            foreach ($colonne as $colonna) {
                $codice = sprintf('PL%03d%03d', $rigo, $colonna);
                $quadri->proponi($codice, $originale->get($codice, 1), 1);
            }
        }
    }

    /**
     * 730 integrativo con il codice 1 (circolare, par. 21.2.1 e 21.2.2):
     * per imposta l'importo da rimborsare dal confronto con il 730-3
     * originario (righi da 171 a 176) e le imposte per cui il 730
     * integrativo non è ammesso (minor credito o maggior debito: va
     * presentato il Redditi PF), anche tra le imposte sostitutive (debito
     * maggiore o credito ed eccedenza minori).
     *
     * @return array{rimborsi: array<int, int>, nonAmmesse: string[]}
     */
    public static function getIntegrativo(QuadriDichiarazione $quadri, QuadriDichiarazione $originale): array
    {
        $rimborsi = [];
        $nonAmmesse = [];
        foreach (self::RIGHI_INTEGRATIVO as $rigo => [$imposta, , $descrizione]) {
            $conguaglio = self::conguaglioIntegrativo($originale, $quadri, $imposta);
            if ($conguaglio === null) {
                $nonAmmesse[] = $descrizione;
            }
            $rimborsi[$rigo] = (int) $conguaglio;
        }
        $c = fn(QuadriDichiarazione $q, int $rigo, int $colonna) => $q->haCampo(sprintf('PL%03d%03d', $rigo, $colonna)) ? $q->getImporto(sprintf('PL%03d%03d', $rigo, $colonna), 1) : 0;
        foreach (self::SOSTITUTIVE_INTEGRATIVO as $rigo => $descrizione) {
            if (($c($quadri, $rigo, 4) > $c($originale, $rigo, 4)) || ($c($quadri, $rigo, 5) + $c($quadri, $rigo, 6) < $c($originale, $rigo, 5) + $c($originale, $rigo, 6))) {
                $nonAmmesse[] = 'imposta sostitutiva ' . $descrizione;
            }
        }
        return ['rimborsi' => $rimborsi, 'nonAmmesse' => $nonAmmesse];
    }

    /**
     * Importo da rimborsare di un'imposta nel 730 integrativo (tabella del
     * par. 21.2.1): null se il 730 integrativo non è ammesso (debito
     * maggiore di quello trattenuto con il 730 originario, credito minore).
     */
    private static function conguaglioIntegrativo(QuadriDichiarazione $originale, QuadriDichiarazione $integrativo, int $rigo): ?int
    {
        $c = fn(QuadriDichiarazione $q, int $colonna) => $q->haCampo(sprintf('PL%03d%03d', $rigo, $colonna)) ? $q->getImporto(sprintf('PL%03d%03d', $rigo, $colonna), 1) : 0;
        [$debitoOriginario, $creditoOriginario] = [$c($originale, 7), $c($originale, 3)];
        [$debito, $credito] = [$c($integrativo, 7), $c($integrativo, 3)];
        if ($creditoOriginario > 0) {
            // credito oltre 12 euro: ammesso solo con un credito almeno uguale; si rimborsa la differenza della parte da rimborsare
            return $credito >= $creditoOriginario ? max(0, $c($integrativo, 5) - $c($originale, 5)) : null;
        }
        if ($debitoOriginario > 0) {
            // debito trattenuto: si restituisce quanto trattenuto in più, più il nuovo credito da rimborsare
            if ($debito > 0) {
                return $debitoOriginario >= $debito ? $debitoOriginario - $debito : null;
            }
            return $debitoOriginario + ($credito > 0 ? $c($integrativo, 5) : 0);
        }
        // originario fino a 12 euro, a debito o a credito, o zero: non ammesso un debito oltre 12 euro
        if ($debito > 0) {
            return null;
        }
        return $credito > 0 ? $c($integrativo, 5) : 0;
    }

    /**
     * Risultato del 730 integrativo con il codice 1 (righi da 171 a 179 del
     * 730-3, par. 19.43.2): per imposta i rimborsi del dichiarante e del
     * coniuge, il totale rimborsato dal sostituto (rigo 178) o, senza
     * sostituto, dall'Agenzia (rigo 179); senza sostituto fino a 12 euro non
     * si rimborsa ma si usa in compensazione con l'F24 (par. 18.9.2).
     *
     * @return array{righi: array<int, array{0: int, 1: int}>, rimborsato: int, rimborsoAgenzia: int, nonRimborsabile: int, nonAmmesse: string[]}
     */
    public static function getRisultatoIntegrativo(QuadriDichiarazione $dichiarante, QuadriDichiarazione $originale, ?QuadriDichiarazione $coniuge = null,
            ?QuadriDichiarazione $originaleConiuge = null, bool $senzaSostituto = false): array
    {
        $dic = self::getIntegrativo($dichiarante, $originale);
        $con = ($coniuge !== null) && ($originaleConiuge !== null) ? self::getIntegrativo($coniuge, $originaleConiuge) : ['rimborsi' => [], 'nonAmmesse' => []];
        $righi = [];
        foreach (array_keys(self::RIGHI_INTEGRATIVO) as $rigo) {
            $righi[$rigo] = [$dic['rimborsi'][$rigo], $con['rimborsi'][$rigo] ?? 0];
        }
        $totale = array_sum(array_map('array_sum', $righi));
        $nonAmmesse = array_merge($dic['nonAmmesse'], array_map(fn(string $imposta) => $imposta . ' del coniuge', $con['nonAmmesse']));
        return [
            'righi' => $righi,
            'rimborsato' => $senzaSostituto ? 0 : $totale,
            'rimborsoAgenzia' => $senzaSostituto && ($totale > self::SOGLIA) ? $totale : 0,
            'nonRimborsabile' => $senzaSostituto && ($totale <= self::SOGLIA) ? $totale : 0,
            'nonAmmesse' => $nonAmmesse,
        ];
    }

    /**
     * Crediti del 730 integrativo senza sostituto fino a 12 euro (par.
     * 18.9.2): non rimborsabili, in compensazione con l'F24 nella colonna 5
     * dei righi da 501 a 506 e nel totale del rigo 545.
     */
    public static function proponiIntegrativoSenzaSostituto(QuadriDichiarazione $dichiarante, QuadriDichiarazione $originale, ?QuadriDichiarazione $coniuge,
            ?QuadriDichiarazione $originaleConiuge, bool $senzaSostituto): void
    {
        $risultato = self::getRisultatoIntegrativo($dichiarante, $originale, $coniuge, $originaleConiuge, $senzaSostituto);
        foreach ([0 => $dichiarante, 1 => $coniuge] as $indice => $quadri) {
            if ($quadri === null) {
                continue;
            }
            $totale = 0;
            foreach (self::RIGHI_INTEGRATIVO as $rigo => [, $f24]) {
                $importo = $risultato['nonRimborsabile'] > 0 ? $risultato['righi'][$rigo][$indice] : 0;
                $quadri->proponi(sprintf('PL%03d005', $f24), $importo ?: null, 1);
                $totale += $importo;
            }
            $quadri->proponi('PL545005', $totale ?: null, 1);
        }
    }

    /**
     * Acconti IRPEF 2026 (righi 94 e 95, circolare par. 19.26.9): dovuti dal
     * rigo differenza (rigo 60) di almeno 52 euro, ridotti con le scelte del
     * rigo F6 (casella per non versarli, importo inferiore); in un'unica
     * rata a novembre sotto 257,52 euro, altrimenti 40 e 60 per cento. Nella
     * congiunta, con un rigo differenza positivo e l'altro negativo o zero, si
     * calcolano sulla somma dei due e vanno a chi ha il rigo positivo. Nel 730
     * integrativo con il codice 1 sono quelli del 730-3 originario.
     */
    public static function proponiAcconti(QuadriDichiarazione $quadri, ?QuadriDichiarazione $coniuge = null, ?QuadriDichiarazione $originale = null): void
    {
        if ($originale !== null) {
            self::accontiOriginari($quadri, $originale);
            return;
        }
        $proprio = $quadri->getImporto('PL060001', 1);
        $altro = $coniuge?->getImporto('PL060001', 1);
        $base = $proprio;
        if (($altro !== null) && (($proprio > 0) !== ($altro > 0))) {
            $base = $proprio > 0 ? $proprio + $altro : 0;
        }
        [$prima, $seconda] = self::rate(self::riduci($quadri, 1, $base >= 52 ? $base : 0));
        $quadri->proponi('PL094007', $prima ?: null, 1);
        $quadri->proponi('PL095007', $seconda ?: null, 1);
    }

    /**
     * Acconto ridotto con il rigo F6 (colonna della casella per non
     * versarlo: 1 IRPEF, 3 addizionale comunale, 5 cedolare secca; colonna
     * successiva l'importo inferiore da versare).
     */
    private static function riduci(QuadriDichiarazione $quadri, int $colonna, int $acconto): int
    {
        if ($quadri->get(sprintf('QF006%03d', $colonna), 1) !== null) {
            return 0;
        }
        $inferiore = $quadri->get(sprintf('QF006%03d', $colonna + 1), 1);
        return $inferiore === null ? $acconto : min($acconto, (int) $inferiore);
    }

    /**
     * Rate dell'acconto: unica a novembre sotto 257,52 euro, altrimenti 40 e
     * 60 per cento.
     *
     * @return array{0: int, 1: int}
     */
    private static function rate(int $acconto): array
    {
        if ($acconto <= 0) {
            return [0, 0];
        }
        if ($acconto < 257.52) {
            return [0, $acconto];
        }
        $prima = (int) round($acconto * 0.4);
        return [$prima, $acconto - $prima];
    }

    /**
     * Righi da 141 a 143 del 730 senza sostituto (acconti compensati
     * internamente), della dichiarazione e, nella congiunta, del coniuge.
     */
    public static function proponiCompensati(QuadriDichiarazione $quadri, ?QuadriDichiarazione $coniuge, bool $senzaSostituto): void
    {
        $versamenti = $senzaSostituto ? self::getVersamentiSenzaSostituto($quadri, $coniuge) : null;
        foreach (['dichiarante' => $quadri, 'coniuge' => $coniuge] as $chi => $q) {
            foreach ([141, 142, 143] as $numero) {
                $q?->proponi(sprintf('PL%03d001', $numero), ($versamenti['compensati'][$chi][$numero] ?? 0) ?: null, 1);
            }
        }
    }

    /**
     * Modello 730 dei dipendenti senza sostituto (circolare, par. 18.8): saldo
     * contabile dei crediti (colonna 3 dei righi 91, 92, 93 e 99) meno i
     * debiti di luglio (colonna 7 dei righi da 91 a 94 e da 96 a 100); se a
     * debito, si imputa alle imposte nell'ordine addizionale comunale, acconto
     * dell'addizionale comunale, addizionale regionale, IRPEF, primo acconto
     * IRPEF, acconto della tassazione separata, imposta sostitutiva, cedolare
     * secca e suo primo acconto (righi da 231 a 239 per l'F24); i secondi
     * acconti (righi 95 e 101) si versano a novembre (righi 244 e 245); il
     * resto degli acconti è compensato internamente con i crediti (righi da
     * 141 a 143). Se a credito, oltre 12 euro lo rimborsa l'Agenzia (rigo
     * 164).
     *
     * Nella congiunta (par. 18.8.1-18.8.3) il saldo contabile è quello
     * complessivo: il credito dell'uno riduce il debito dell'altro, il debito
     * di ciascuno è imputato alle sue imposte e i righi sono sommati, salvo le
     * addizionali con il domicilio fiscale diverso (righi da 241 a 243).
     *
     * @return array{righi: array<int, int>, saldoF24: int, accontoF24: int, rimborsoAgenzia: int, compensati: array{dichiarante: array<int, int>, coniuge: array<int, int>}}
     */
    public static function getVersamentiSenzaSostituto(QuadriDichiarazione $quadri, ?QuadriDichiarazione $coniuge = null): array
    {
        $saldo = function (QuadriDichiarazione $q): int {
            $c = fn(int $rigo, int $colonna) => $q->getImporto(sprintf('PL%03d%03d', $rigo, $colonna), 1);
            // crediti della colonna 3 meno la parte in compensazione con il quadro I (colonna 4)
            $saldo = $c(91, 3) + $c(92, 3) + $c(93, 3) + $c(99, 3) - $c(91, 4) - $c(92, 4) - $c(93, 4) - $c(99, 4);
            foreach ([91, 92, 93, 94, 96, 97, 98, 99, 100] as $rigo) {
                $saldo -= $c($rigo, 7);
            }
            return $saldo;
        };
        $saldoDic = $saldo($quadri);
        $saldoCon = $coniuge === null ? 0 : $saldo($coniuge);
        $complessivo = $saldoDic + $saldoCon;
        // importo da versare per ciascuno (par. 18.8.1): il credito dell'uno riduce il debito dell'altro
        $totDic = max(0, -$saldoDic);
        $totCon = max(0, -$saldoCon);
        if (($saldoDic < 0) && ($saldoCon > 0)) {
            [$totDic, $totCon] = [max(0, $totDic - $saldoCon), 0];
        } elseif (($saldoCon < 0) && ($saldoDic > 0)) {
            [$totDic, $totCon] = [0, max(0, $totCon - $saldoDic)];
        }
        if ($complessivo >= 0) {
            [$totDic, $totCon] = [0, 0];
        }
        $imputa = function (?QuadriDichiarazione $q, int $totale): array {
            $f24 = array_fill_keys([93, 97, 92, 91, 94, 96, 98, 99, 100], 0);
            foreach (array_keys($f24) as $rigo) {
                $f24[$rigo] = $q === null ? 0 : min($q->getImporto(sprintf('PL%03d007', $rigo), 1), $totale);
                $totale -= $f24[$rigo];
            }
            return $f24;
        };
        $dic = $imputa($quadri, $totDic);
        $con = $imputa($coniuge, $totCon);
        $c = fn(?QuadriDichiarazione $q, int $rigo) => $q === null ? 0 : $q->getImporto(sprintf('PL%03d007', $rigo), 1);
        $codice = fn(?QuadriDichiarazione $q, int $rigo) => $q?->get(sprintf('PL%03d001', $rigo), 1);
        // addizionali del coniuge nei righi 241-243 se il domicilio è diverso da quello del dichiarante
        $diverso = fn(int $rigo) => ($coniuge !== null) && ($con[$rigo] > 0) && ($dic[$rigo] > 0) && ($codice($quadri, $rigo) !== $codice($coniuge, $rigo));
        $righi = [231 => $dic[91] + $con[91], 232 => $dic[92] + ($diverso(92) ? 0 : $con[92]), 233 => $dic[93] + ($diverso(93) ? 0 : $con[93]), 234 => $dic[94] + $con[94],
            235 => $dic[96] + $con[96], 236 => $dic[97] + ($diverso(97) ? 0 : $con[97]), 237 => $dic[98] + $con[98], 238 => $dic[99] + $con[99], 239 => $dic[100] + $con[100],
            241 => $diverso(92) ? $con[92] : 0, 242 => $diverso(93) ? $con[93] : 0, 243 => $diverso(97) ? $con[97] : 0,
            244 => $c($quadri, 95) + $c($coniuge, 95), 245 => $c($quadri, 101) + $c($coniuge, 101)];
        $compensati = fn(?QuadriDichiarazione $q, array $f24) => [141 => $c($q, 94) - $f24[94], 142 => $c($q, 97) - $f24[97], 143 => $c($q, 100) - $f24[100]];
        return [
            'righi' => $righi,
            'saldoF24' => $complessivo < 0 ? -$complessivo : 0,
            'accontoF24' => $righi[244] + $righi[245],
            'rimborsoAgenzia' => $complessivo > self::SOGLIA ? $complessivo : 0,
            'compensati' => ['dichiarante' => $compensati($quadri, $dic), 'coniuge' => $compensati($coniuge, $con)],
        ];
    }

    /**
     * Risultato della liquidazione (righi da 161 a 166 del 730-3, par.
     * 19.26.1): per ogni contribuente il saldo contabile degli importi da
     * trattenere (righi 91, 92, 93, 96, 97, 98 e 99 e prime rate di acconto
     * dei righi 94 e 100) meno i crediti da rimborsare (colonna 5); nella
     * congiunta il credito dell'uno paga prima il debito dell'altro. Le
     * seconde rate di acconto (righi 95 e 101) si trattengono a novembre.
     * Senza sostituto il debito si versa con l'F24 e il credito lo rimborsa
     * l'Agenzia. Le imposte sostitutive a debito (rigo 545, colonna 6) si
     * versano con l'F24.
     *
     * @return array{trattenuto: int, secondaRata: int, rimborsato: int, versareF24: int, accontoF24: int, rimborsoAgenzia: int, sostitutiveF24: int}
     */
    public static function getRisultato(QuadriDichiarazione $dichiarante, ?QuadriDichiarazione $coniuge = null, bool $senzaSostituto = false): array
    {
        if ($senzaSostituto) {
            $versamenti = self::getVersamentiSenzaSostituto($dichiarante, $coniuge);
            return ['trattenuto' => 0, 'secondaRata' => 0, 'rimborsato' => 0, 'versareF24' => $versamenti['saldoF24'], 'accontoF24' => $versamenti['accontoF24'],
                'rimborsoAgenzia' => $versamenti['rimborsoAgenzia'], 'sostitutiveF24' => $dichiarante->getImporto('PL545006', 1) + (int) $coniuge?->getImporto('PL545006', 1)];
        }
        $saldo = 0;
        $seconda = 0;
        $sostitutive = 0;
        foreach (array_filter([$dichiarante, $coniuge]) as $quadri) {
            $q = fn(int $rigo, int $colonna) => $quadri->getImporto(sprintf('PL%03d%03d', $rigo, $colonna), 1);
            foreach ([91, 92, 93, 96, 97, 98, 99, 94, 100] as $rigo) {
                $saldo += $q($rigo, 7);
            }
            foreach ([91, 92, 93, 99] as $rigo) {
                $saldo -= $q($rigo, 5);
            }
            $seconda += $q(95, 7) + $q(101, 7);
            $sostitutive += $q(545, 6);
        }
        return [
            'trattenuto' => $saldo > 0 ? $saldo : 0,
            'secondaRata' => $seconda,
            'rimborsato' => $saldo < 0 ? -$saldo : 0,
            'versareF24' => 0,
            'accontoF24' => 0,
            'rimborsoAgenzia' => 0,
            'sostitutiveF24' => $sostitutive,
        ];
    }

    /**
     * Rateazione del saldo e del primo acconto (rigo F6, colonna 7, da 2 a
     * 7 rate): nel conguaglio del sostituto o nei versamenti con l'F24 senza
     * sostituto; nella congiunta quella del dichiarante. Senza importi da
     * trattenere o versare non c'è rateazione.
     */
    public static function getNumeroRate(QuadriDichiarazione $dichiarante, array $risultato): ?int
    {
        $rate = $dichiarante->getImporto('QF006007', 1);
        if (($rate < 2) || ($rate > 7) || ($risultato['trattenuto'] + $risultato['versareF24'] === 0)) {
            return null;
        }
        return $rate;
    }

    /**
     * Riepilogo per la scheda della dichiarazione (importi non nulli); nel
     * 730 integrativo con il codice 1 gli importi da rimborsare dal
     * confronto con il 730-3 originario invece dei righi da 161 a 164.
     *
     * @param array{righi: array<int, array{0: int, 1: int}>, rimborsato: int, rimborsoAgenzia: int, nonRimborsabile: int}|null $integrativo
     * @return array<string, int>
     */
    public static function getRiepilogo(QuadriDichiarazione $quadri, ?QuadriDichiarazione $coniuge = null, bool $senzaSostituto = false, ?array $integrativo = null): array
    {
        $q = fn(int $rigo, int $colonna = 1) => $quadri->getImporto(sprintf('PL%03d%03d', $rigo, $colonna), 1);
        $esito = fn(int $rigo) => $q($rigo, 7) + $q($rigo, 6) - $q($rigo, 3) - $q($rigo, 2);
        $risultato = self::getRisultato($quadri, $coniuge, $senzaSostituto);
        $righi = [
            'Reddito complessivo (730-3, rigo 11)' => $q(11),
            'Imposta lorda (rigo 16)' => $q(16),
            'Detrazioni e crediti (rigo 48)' => $q(48),
            'Imposta netta (rigo 50)' => $q(50),
            'Ritenute (rigo 59)' => $q(59),
            'Differenza (rigo 60)' => $q(60),
            'IRPEF a debito (+) o a credito (-) (rigo 91)' => $esito(91),
            'Addizionale regionale (rigo 92)' => $esito(92),
            'Addizionale comunale (rigo 93)' => $esito(93),
            'Acconto IRPEF 2026, prima e seconda rata (righi 94 e 95)' => $q(94, 7) + $q(95, 7),
            'Acconto addizionale comunale 2026 (rigo 97)' => $q(97, 7),
            'Cedolare secca (rigo 99)' => $esito(99),
            'Imposta sostitutiva premi di risultato (rigo 98)' => $q(98, 7),
            ($coniuge === null ? '' : 'Con il coniuge: ') . 'trattenuto in busta paga, saldo e primo acconto (rigo 161)' => $risultato['trattenuto'],
            ($coniuge === null ? '' : 'Con il coniuge: ') . 'trattenuto a novembre, secondo acconto (rigo 161)' => $risultato['secondaRata'],
            ($coniuge === null ? '' : 'Con il coniuge: ') . 'rimborsato in busta paga (rigo 163)' => $risultato['rimborsato'],
            'Da versare con l\'F24 a giugno, senza sostituto (rigo 162)' => $risultato['versareF24'],
            'Da versare con l\'F24 a novembre, secondo acconto, senza sostituto (rigo 162)' => $risultato['accontoF24'],
            'Rimborsato dall\'Agenzia delle Entrate, senza sostituto (rigo 164)' => $risultato['rimborsoAgenzia'],
            'Imposte sostitutive da versare con l\'F24 (rigo 165)' => $risultato['sostitutiveF24'],
        ];
        if ($integrativo !== null) {
            $righi = array_filter($righi, fn(string $voce) => preg_match('/\(rigo 16[1-4]\)/', $voce) !== 1, ARRAY_FILTER_USE_KEY);
            foreach (self::RIGHI_INTEGRATIVO as $rigo => [, , $imposta]) {
                $righi['730 integrativo, ' . $imposta . ' da rimborsare (rigo ' . $rigo . ')'] = array_sum($integrativo['righi'][$rigo]);
            }
            $righi['730 integrativo: rimborsato in busta paga (rigo 178)'] = $integrativo['rimborsato'];
            $righi['730 integrativo: rimborsato dall\'Agenzia delle Entrate, senza sostituto (rigo 179)'] = $integrativo['rimborsoAgenzia'];
            $righi['730 integrativo: credito fino a 12 euro da usare con l\'F24, senza sostituto (righi da 501 a 506)'] = $integrativo['nonRimborsabile'];
        }
        return array_filter($righi, fn(int $importo) => $importo !== 0);
    }

    /**
     * Credito per le imposte pagate all'estero (rigo 145 del 730-3): per
     * anno di produzione del reddito il credito utilizzato (rigo RN29 del PF)
     * e la sua ripartizione per Stato, in proporzione all'imposta estera
     * entro il limite della quota di imposta lorda (colonna 11 dei righi CE);
     * due Stati per rigo, gli altri anni e Stati nei moduli successivi.
     */
    private function proponiCreditoEstero(QuadriDichiarazione $redditi, QuadriDichiarazione $quadri): void
    {
        $totale = $redditi->getImporto('RN029002', 1);
        $stati = [];
        foreach ($redditi->getModuli() as $modulo) {
            for ($rigo = 1; $rigo <= 3; $rigo++) {
                $limite = $redditi->getImporto(sprintf('CE%03d011', $rigo), $modulo);
                $stato = $redditi->get(sprintf('CE%03d001', $rigo), $modulo);
                if (($limite > 0) && ($stato !== null)) {
                    $anno = (int) $redditi->get(sprintf('CE%03d002', $rigo), $modulo);
                    $chiave = $anno . '|' . str_pad($stato, 3, '0', STR_PAD_LEFT);
                    $stati[$chiave] = ($stati[$chiave] ?? 0) + $limite;
                }
            }
        }
        $somma = array_sum($stati);
        if (($totale <= 0) || ($somma <= 0)) {
            return;
        }
        $perAnno = [];
        $assegnato = 0;
        $ultima = array_key_last($stati);
        foreach ($stati as $chiave => $limite) {
            [$anno, $stato] = explode('|', $chiave);
            $credito = $chiave === $ultima ? $totale - $assegnato : (int) round($totale * $limite / $somma);
            $assegnato += $credito;
            $perAnno[$anno][$stato] = $credito;
        }
        $modulo = 1;
        foreach ($perAnno as $anno => $crediti) {
            foreach (array_chunk($crediti, 2, true) as $coppia) {
                $quadri->proponi('PL145001', (string) $anno, $modulo);
                $quadri->proponi('PL145002', array_sum($crediti), $modulo);
                $colonna = 3;
                foreach ($coppia as $stato => $credito) {
                    $quadri->proponi(sprintf('PL145%03d', $colonna), (string) $stato, $modulo);
                    $quadri->proponi(sprintf('PL145%03d', $colonna + 1), $credito ?: null, $modulo);
                    $colonna += 2;
                }
                $modulo++;
            }
        }
    }

    /**
     * Imposte sostitutive del 730-3 (righi da 301 a 323, circolare par.
     * 19.27) dai righi RW, RT, RM e RX del PF: imposta dovuta, eccedenza
     * della dichiarazione precedente al netto della parte compensata,
     * acconti versati, debito e credito, eccedenza di versamento, credito
     * in compensazione e rimborso; acconti 2026 di IVIE, IVAFE e imposta
     * sulle cripto-attività come per l'IRPEF e delle lezioni private (righi
     * 318 e 319, dal rigo RM37 del PF), ridotti o azzerati con il rigo F6;
     * debiti e crediti nei righi per l'F24 (da 507 a 529).
     *
     * @return int totale dei debiti da versare con l'F24
     */
    private function proponiSostitutive(QuadriDichiarazione $redditi, QuadriDichiarazione $quadri, \Closure $proponi, bool $integrativo = false): int
    {
        $pf = fn(string $codice) => $redditi->haCampo($codice) ? $redditi->getImporto($codice, 1) : 0;
        // rigo del 730-3 => [imposta dovuta, eccedenza precedente, compensata, acconti versati, rigo RX, rigo F24]
        $imposte = [
            301 => ['RW008001', 'RW008002', 'RW008003', 'RW008004', 'RX027', 507],
            304 => ['RW007001', 'RW007002', 'RW007003', 'RW007004', 'RX025', 510],
            307 => ['RW006001', 'RW006002', 'RW006003', 'RW006004', 'RX026', 513],
            310 => [null, null, null, null, 'RX007', 516],
            311 => [null, null, null, null, 'RX006', 517],
            312 => [null, null, null, null, 'RX008', 518],
            313 => [null, null, null, null, 'RX009', 519],
            314 => [null, null, null, null, 'RX014', 520],
            315 => [null, null, null, null, 'RX017', 521],
            316 => [null, null, null, null, 'RX016', 522],
            317 => ['RM037007', 'RM037002', 'RM037003', 'RM037004', 'RX018', 523],
            320 => [null, null, null, null, 'RX019', 526],
            321 => ['RT064001+RT074001', 'RT111001', 'RT111002', null, 'RX020', 527],
            322 => ['RT090001', 'RT112001', null, null, 'RX021', 528],
            323 => [null, null, null, null, 'RX011', 529],
        ];
        $debiti = 0;
        foreach ($imposte as $rigo => [$dovuta, $eccedenza, $compensata, $acconti, $rx, $f24]) {
            $somma = fn(?string $codici) => $codici === null ? 0 : array_sum(array_map($pf, explode('+', $codici)));
            $debito = $pf($rx . '001');
            // imposte dei frontalieri (rigo M38) e dei pensionati esteri (rigo M54): dovute oltre 12 euro (par. 19.51.12 e 19.51.13)
            if (in_array($rigo, [320, 323], true) && ($debito <= self::SOGLIA)) {
                $debito = 0;
            }
            $credito = $pf($rx . '002');
            $proponi($rigo, 1, $somma($dovuta));
            $proponi($rigo, 2, max(0, $somma($eccedenza) - $somma($compensata)));
            $proponi($rigo, 3, $somma($acconti));
            $proponi($rigo, 4, $debito);
            $proponi($rigo, 5, $credito);
            $proponi($rigo, 6, $pf($rx . '003'));
            $proponi($f24, 6, $debito);
            $debiti += $debito;
        }
        // acconti 2026 di IVIE, IVAFE, imposta sulle cripto-attività e lezioni private (righi 302-303, 305-306, 308-309, 318-319 e F24 508-509,
        // 511-512, 514-515, 524-525), ridotti con il rigo F6 (colonne 8-9, 10-11, 12-13 e 14-15)
        $dovute = \Dichiarativi\Application\Services\Redditi\PropostaEsteri::getImposteDovute($redditi);
        $acconti = [];
        foreach (['cripto' => 8, 'ivie' => 10, 'ivafe' => 12] as $tipo => $colonna) {
            $acconti[$tipo] = [$colonna, VersamentiRedditi::acconti((float) $dovute[$tipo], false)];
        }
        $acconti['lezioni'] = [14, [(float) $pf('RM037010'), (float) $pf('RM037011')]];
        foreach (['cripto' => [302, 508], 'ivie' => [305, 511], 'ivafe' => [308, 514], 'lezioni' => [318, 524]] as $tipo => [$rigo, $f24]) {
            [$colonna, [$primo, $secondo]] = $acconti[$tipo];
            $acconto = (int) $primo + (int) $secondo;
            $ridotto = self::riduci($quadri, $colonna, $acconto);
            if ($ridotto !== $acconto) {
                [$primo, $secondo] = self::rate($ridotto);
            }
            $proponi($rigo, 4, (int) $primo);
            $proponi($rigo + 1, 4, (int) $secondo);
            $proponi($f24, 6, (int) $primo);
            $proponi($f24 + 1, 6, (int) $secondo);
            $debiti += (int) $primo + (int) $secondo;
        }
        $this->proponiCreditiSostitutive($quadri, $proponi, array_map(fn(array $riga) => $riga[5], $imposte), $integrativo);
        return $debiti;
    }

    /**
     * Crediti delle imposte sostitutive (circolare, par. 19.50.1): in
     * compensazione con l'F24 (colonna 7, nell'ordine dei righi) fino ai
     * debiti delle stesse imposte più l'importo del rigo I2 (tutto con la
     * casella), il resto rimborsato (colonna 8) se oltre 12 euro, altrimenti
     * anch'esso in compensazione; righi senza la colonna 7 tutto a rimborso.
     * Nel 730 integrativo i crediti non pagano d'ufficio i debiti delle
     * imposte sostitutive: in compensazione solo l'importo del rigo I2
     * (circolare, cap. 21.2, lettera a).
     *
     * @param array<int, int> $righiF24 rigo del 730-3 => rigo dei crediti per l'F24
     */
    private function proponiCreditiSostitutive(QuadriDichiarazione $quadri, \Closure $proponi, array $righiF24, bool $integrativo = false): void
    {
        $c = fn(int $rigo, int $colonna) => $quadri->getImporto(sprintf('PL%03d%03d', $rigo, $colonna), 1);
        $crediti = [];
        $debiti = 0;
        foreach ($righiF24 as $rigo => $f24) {
            $crediti[$rigo] = $c($rigo, 5) + $c($rigo, 6);
            $debiti += $c($rigo, 6) === 0 ? $c($rigo, 4) : 0;
        }
        foreach ([302, 303, 305, 306, 308, 309, 318, 319] as $rigo) {
            $debiti += $c($rigo, 4);
        }
        $totale = array_sum($crediti);
        $compensabile = $quadri->get('QI002002', 1) !== null ? $totale : min($totale, ($integrativo ? 0 : $debiti) + $quadri->getImporto('QI002001', 1));
        foreach ($crediti as $rigo => $credito) {
            $compensazione = 0;
            if ($quadri->haCampo(sprintf('PL%03d007', $rigo))) {
                $compensazione = min($credito, $compensabile);
                $compensabile -= $compensazione;
                if (($credito - $compensazione) <= self::SOGLIA) {
                    $compensazione = $credito;
                }
            }
            $rimborso = $credito - $compensazione;
            $proponi($rigo, 7, $totale > 0 ? $compensazione : 0);
            $proponi($rigo, 8, $rimborso > self::SOGLIA ? $rimborso : 0);
            $proponi($righiF24[$rigo], 4, $compensazione);
        }
    }

    /**
     * Colonne 2, 3, 6 e 7 del rigo dell'imposta dal suo saldo (positivo a
     * debito, negativo a credito).
     */
    private function esito(QuadriDichiarazione $quadri, int $numero, int $importo): void
    {
        $colonna = match (true) {
            $importo > self::SOGLIA => 7,
            $importo > 0 => 6,
            $importo < -self::SOGLIA => 3,
            $importo < 0 => 2,
            default => null,
        };
        foreach ([2, 3, 6, 7] as $altra) {
            $quadri->proponi(sprintf('PL%03d%03d', $numero, $altra), $altra === $colonna ? abs($importo) : null, 1);
        }
    }
}

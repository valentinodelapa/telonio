<?php

namespace Dichiarativi\Application\Services\Redditi;

use Anagrafica\Application\Entities\Comune;
use Anagrafica\Application\Entities\Soggetto;
use Anagrafica\Application\Enumerations\TipoIndirizzo;
use Anagrafica\Application\Models\DatiFiscaliModel;
use Anagrafica\Application\Models\IndirizzoModel;
use Deleghe\Application\Entities\Credito;
use Deleghe\Application\Entities\Versamento;
use Deleghe\Application\Enumerations\SezioneCodiceTributo;
use Deleghe\Application\Enumerations\SezioneF24;
use Deleghe\Application\Enumerations\StatoDelega;
use Deleghe\Application\Models\CodiceTributoModel;
use Deleghe\Application\Models\CreditoModel;
use Deleghe\Application\Models\VersamentoModel;
use Deleghe\Application\Services\ArchivioVersamenti;
use Deleghe\Application\Services\CalcoloRateazione;
use Deleghe\Application\Services\RateazioneService;
use Dichiarativi\Application\Entities\Dichiarazione;
use Dichiarativi\Application\Enumerations\ModelloDichiarativo;
use Dichiarativi\Application\Enumerations\ModalitaSaldo;
use Dichiarativi\Application\Services\Iva\RegioniVt;
use Dichiarativi\Application\Services\Isa\ConcordatoIsa;
use Dichiarativi\Application\Services\Modello730\Liquidazione730;
use Dichiarativi\Application\Services\Modello730\Proposta730;
use Dichiarativi\Application\Services\QuadriDichiarazione;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\HelperClasses\DataMapper;
use Telonio\Application\HelperClasses\Calendario;

/**
 * Versamenti dei modelli Redditi PF e SC in Deleghe F24 (saldo e primo
 * acconto entro il 30 giugno, secondo o unico acconto entro il 30 novembre
 * dell'anno successivo, art. 17 D.P.R. 435/2001; termini delle istruzioni,
 * fascicolo 1, righi RN62 e LC2, e delle istruzioni generali dei modelli
 * delle società, par. 4; per Redditi SC l'esercizio coincide con l'anno
 * solare). Redditi SC: IRES 2003, acconti 2001 e 2002
 * (PropostaRedditiSocieta::getAccontiIres), credito IRES in compensazione
 * (RX1, col. 5). Redditi PF:
 * - IRPEF 4001, acconti 4033 e 4034; maggiorazione dell'acconto per il
 *   primo periodo di adesione al concordato preventivo biennale 4068
 *   (ConcordatoIsa);
 * - addizionale regionale 3801 (sezione Regioni, codice della regione del
 *   domicilio al 1° gennaio); comunale 3844 e acconto 3843 (sezione IMU e
 *   altri tributi locali, codice catastale del comune);
 * - cedolare secca 1842, acconti 1840 e 1841;
 * - imposta sostitutiva dei forfetari 1792, acconti 1790 e 1791;
 * - IVIE 4041, acconti 4044 e 4045; IVAFE 4043, acconti 4047 e 4048;
 *   imposta sulle cripto-attività 1727, acconti 1728 e 1729 (istruzioni
 *   del quadro RW, fascicolo 2: modalità e termini dell'IRPEF);
 * - imposte sostitutive sui premi di risultato (RX5) 1816 e sulle mance
 *   del settore turistico-alberghiero (RX6) 1838;
 * - imposta sostitutiva sui redditi di capitale di fonte estera (RM31)
 *   1242; depositi a garanzia 1245, acconto della tassazione separata
 *   4200, frontalieri svizzeri 1863, addizionale su bonus e stock option
 *   1684, pignoramento presso terzi e beni sequestrati 4040, lezioni
 *   private 1856 e acconti 1854 e 1855, pensionati esteri 1899; le altre
 *   imposte del quadro RM (RM32, RM35, RM39, RM62, RM91) con un avviso;
 * - imposte sostitutive del quadro RT: plusvalenze 1100, cripto-attività
 *   in regime dichiarativo 1715 (senza acconti).
 *
 * Saldo e primo acconto si possono differire di 30 giorni con la
 * maggiorazione dello 0,40 per cento (art. 17, comma 2, D.P.R. 435/2001) e
 * versare a rate mensili fino a dicembre con gli interessi (art. 20 D.Lgs.
 * 241/1997): il piano di rateazione si crea in Deleghe.
 *
 * I crediti in compensazione (col. 5 del quadro RX) sono registrati come
 * crediti di Deleghe dal 1° gennaio successivo; oltre 5.000 euro solo
 * alla presentazione e dal decimo giorno successivo (art. 17 D.Lgs.
 * 241/1997).
 */
class VersamentiRedditi
{

    private const LIMITE_CREDITO_LIBERO = 5000.0;

    /** IRPEF, addizionali, IVIE, IVAFE e cripto-attività fino a 12 euro: né versamento né compensazione (istruzioni, fascicolo 1, parte I, e quadro RW) */
    private const IMPORTO_MINIMO = 12.0;
    private const CODICI_SOGLIA = ['2003', '3800', '4001', '3801', '3844', '3843', '4041', '4043', '1727'];

    /** Codici degli acconti versati per anno di riferimento */
    public const ACCONTI = ['irpef' => ['4033', '4034'], 'cedolare' => ['1840', '1841'], 'comunale' => ['3843'], 'forfetario' => ['1790', '1791'],
        'ivie' => ['4044', '4045'], 'ivafe' => ['4047', '4048'], 'cripto' => ['1728', '1729']];

    public function __construct(private DataMapper $dataMapper = new DataMapper())
    {

    }

    /**
     * Registra (o sostituisce) saldi e acconti da versare.
     *
     * @return string[]
     */
    public function registraVersamenti(Dichiarazione $dichiarazione, QuadriDichiarazione $quadri): array
    {
        $anno = $dichiarazione->anno;
        $soggetto = $dichiarazione->soggetto;
        $q = fn(string $codice) => (float) $quadri->getImporto($codice, 1);
        $differito = $dichiarazione->modalitaSaldo === ModalitaSaldo::differito;
        $giugno = Calendario::termineFiscale(new SismaDate(($anno + 1) . ($differito ? '-07-30' : '-06-30')));
        $novembre = Calendario::termineFiscale(new SismaDate(($anno + 1) . '-11-30'));
        $regione = $this->getCodiceRegione($soggetto, $anno);
        $comune = self::getDomicilio($this->dataMapper, $soggetto, new \DateTimeImmutable($anno . '-01-01'));
        $comuneAcconto = self::getDomicilio($this->dataMapper, $soggetto, new \DateTimeImmutable(($anno + 1) . '-01-01'));
        $forfetario = $q('LM042001');
        $accontoForfetario = $forfetario >= 52 ? $forfetario : 0.0;
        $primaRataForfetario = round($accontoForfetario * 0.4) > 103 ? round($accontoForfetario * 0.4) : 0.0;
        // IVIE, IVAFE e imposta sulle cripto-attività: con le modalità e i termini dell'IRPEF, anche per gli acconti (istruzioni del quadro RW)
        $isa = (new DatiFiscaliModel($this->dataMapper))->getVigenteAl($soggetto, new SismaDate($anno . '-12-31'))?->soggettoIsa ?? false;
        $maggiorazioneCpb = (new ConcordatoIsa($this->dataMapper))->getMaggiorazioneAcconto($dichiarazione, $quadri);
        $esteri = [];
        foreach (['ivie' => ['4041', '4044', '4045', 'RX025001', 'IVIE'], 'ivafe' => ['4043', '4047', '4048', 'RX026001', 'IVAFE'], 'cripto' => ['1727', '1728', '1729', 'RX027001', 'imposta sulle cripto-attività']]
                as $tipo => [$saldo, $primo, $secondo, $rigo, $nome]) {
            [$primaRata, $secondaRata] = self::acconti((float) PropostaEsteri::getImposteDovute($quadri)[$tipo], $isa);
            $esteri[] = [SezioneF24::erario, $saldo, $q($rigo), $anno, $giugno, null, 'Saldo ' . $nome];
            $esteri[] = [SezioneF24::erario, $primo, $primaRata, $anno + 1, $giugno, null, 'Primo acconto ' . $nome];
            $esteri[] = [SezioneF24::erario, $secondo, $secondaRata, $anno + 1, $novembre, null, 'Secondo o unico acconto ' . $nome];
        }
        $voci = [
            [SezioneF24::erario, '4001', $q('RX001001'), $anno, $giugno, null, 'Saldo IRPEF'],
            [SezioneF24::erario, '4033', $q('RN062001'), $anno + 1, $giugno, null, 'Primo acconto IRPEF'],
            [SezioneF24::erario, '4034', $q('RN062002'), $anno + 1, $novembre, null, 'Secondo o unico acconto IRPEF'],
            // maggiorazione dell'acconto per il primo periodo di adesione al concordato preventivo biennale (art. 20, c. 2-3, D.Lgs. 13/2024)
            [SezioneF24::erario, '4068', (float) ($maggiorazioneCpb['importo'] ?? 0), $anno + 1, $novembre, null, 'Maggiorazione acconto concordato preventivo biennale'],
            [SezioneF24::regioni, '3801', $q('RX002001'), $anno, $giugno, $regione, 'Saldo addizionale regionale'],
            [SezioneF24::tributiLocali, '3844', $q('RX003001'), $anno, $giugno, $comune?->codiceCatastale, 'Saldo addizionale comunale'],
            [SezioneF24::tributiLocali, '3843', $q('RV017008'), $anno + 1, $giugno, $comuneAcconto?->codiceCatastale, 'Acconto addizionale comunale'],
            [SezioneF24::erario, '1842', $q('RX004001'), $anno, $giugno, null, 'Saldo cedolare secca'],
            [SezioneF24::erario, '1840', $q('LC002001'), $anno + 1, $giugno, null, 'Primo acconto cedolare secca'],
            [SezioneF24::erario, '1841', $q('LC002002'), $anno + 1, $novembre, null, 'Secondo o unico acconto cedolare secca'],
            [SezioneF24::erario, '1792', $q('LM046001'), $anno, $giugno, null, 'Saldo imposta sostitutiva forfetari'],
            [SezioneF24::erario, '1790', $primaRataForfetario, $anno + 1, $giugno, null, 'Primo acconto imposta sostitutiva forfetari'],
            [SezioneF24::erario, '1791', $accontoForfetario - $primaRataForfetario, $anno + 1, $novembre, null, 'Secondo o unico acconto imposta sostitutiva forfetari'],
            ...$esteri,
            [SezioneF24::erario, '1242', $q('RX007001'), $anno, $giugno, null, 'Imposta sostitutiva sui redditi di capitale di fonte estera'],
            [SezioneF24::erario, '1816', $q('RX005001'), $anno, $giugno, null, 'Imposta sostitutiva sui premi di risultato'],
            [SezioneF24::erario, '1838', $q('RX006001'), $anno, $giugno, null, 'Imposta sostitutiva sulle mance'],
            // altre imposte del quadro RM (codici dell'archivio dei codici tributo dell'Agenzia)
            [SezioneF24::erario, '1245', $q('RX009001'), $anno, $giugno, null, 'Prelievo sui proventi da depositi a garanzia'],
            [SezioneF24::erario, '4200', $q('RX012001'), $anno, $giugno, null, 'Acconto delle imposte sui redditi a tassazione separata'],
            [SezioneF24::erario, '1863', $q('RX011001'), $anno, $giugno, null, 'Imposta sostitutiva dei frontalieri svizzeri'],
            [SezioneF24::erario, '1684', $q('RX014001'), $anno, $giugno, null, 'Addizionale su bonus e stock option'],
            [SezioneF24::erario, '4040', $q('RX016001'), $anno, $giugno, null, 'Imposta sui redditi da pignoramento presso terzi e beni sequestrati'],
            [SezioneF24::erario, '1856', $q('RX018001'), $anno, $giugno, null, 'Saldo imposta sostitutiva sulle lezioni private'],
            [SezioneF24::erario, '1854', $q('RM037010'), $anno + 1, $giugno, null, 'Primo acconto imposta sostitutiva sulle lezioni private'],
            [SezioneF24::erario, '1855', $q('RM037011'), $anno + 1, $novembre, null, 'Secondo o unico acconto imposta sostitutiva sulle lezioni private'],
            [SezioneF24::erario, '1899', $q('RX019001'), $anno, $giugno, null, 'Imposta sostitutiva dei pensionati esteri (art. 24-ter Tuir)'],
            [SezioneF24::erario, '1100', $q('RX020001'), $anno, $giugno, null, 'Imposta sostitutiva sulle plusvalenze'],
            [SezioneF24::erario, '1715', $q('RX021001'), $anno, $giugno, null, 'Imposta sostitutiva sulle plusvalenze delle cripto-attività'],
        ];
        if ($dichiarazione->modello === ModelloDichiarativo::irap) {
            // IRAP: saldo 3800 (IR26) e acconti 3812 e 3813 (art. 30 D.Lgs. 446/1997) nella sezione Regioni, con la regione del domicilio fiscale
            [$primoIrap, $secondoIrap] = \Dichiarativi\Application\Services\Irap\PropostaIrap::getAcconti((float) ($quadri->getImporto('IR021001', 1) - $quadri->getImporto('IR022004', 1)),
                    $soggetto->tipoSoggetto === \Anagrafica\Application\Enumerations\TipoSoggetto::societaPersone, $isa);
            $regioneIrap = $quadri->get('IR001001', 1) === null ? $regione : sprintf('%02d', (int) $quadri->get('IR001001', 1));
            $voci = [
                [SezioneF24::regioni, '3800', $q('IR026001'), $anno, $giugno, $regioneIrap, 'Saldo IRAP'],
                [SezioneF24::regioni, '3812', $primoIrap, $anno + 1, $giugno, $regioneIrap, 'Primo acconto IRAP'],
                [SezioneF24::regioni, '3813', $secondoIrap, $anno + 1, $novembre, $regioneIrap, 'Secondo o unico acconto IRAP'],
            ];
        }
        if ($dichiarazione->modello === ModelloDichiarativo::consolidato) {
            // IRES del consolidato: saldo 2003 (CN20, col. 2) e acconti 2001 e 2002 sull'IRES dovuta (CN13), versati dalla consolidante
            [$primoIres, $secondoIres] = PropostaRedditiSocieta::getAccontiIres((float) $quadri->getImporto('CN013001', 1), $isa);
            $voci = [
                [SezioneF24::erario, '2003', $q('CN020002'), $anno, $giugno, null, 'Saldo IRES del consolidato'],
                [SezioneF24::erario, '2001', $primoIres, $anno + 1, $giugno, null, 'Primo acconto IRES del consolidato'],
                [SezioneF24::erario, '2002', $secondoIres, $anno + 1, $novembre, null, 'Secondo o unico acconto IRES del consolidato'],
            ];
        }
        if (in_array($dichiarazione->modello, [ModelloDichiarativo::redditiSc, ModelloDichiarativo::redditiEnc], true)) {
            // IRES: saldo 2003 (RX1, col. 1) e acconti 2001 e 2002 sull'IRES dovuta (RN17 di SC, RN28 di ENC) con il metodo storico (istruzioni generali, par. 4.2)
            $dovuta = $quadri->getImporto($dichiarazione->modello === ModelloDichiarativo::redditiEnc ? 'RN028001' : 'RN017001', 1);
            [$primoIres, $secondoIres] = PropostaRedditiSocieta::getAccontiIres((float) max(0, $dovuta), $isa);
            $voci = [
                [SezioneF24::erario, '2003', $q('RX001001'), $anno, $giugno, null, 'Saldo IRES'],
                [SezioneF24::erario, '2001', $primoIres, $anno + 1, $giugno, null, 'Primo acconto IRES'],
                [SezioneF24::erario, '2002', $secondoIres, $anno + 1, $novembre, null, 'Secondo o unico acconto IRES'],
            ];
        }
        if ($dichiarazione->modello === ModelloDichiarativo::modello730) {
            $voci = $this->getVoci730($dichiarazione, $quadri, $giugno, $novembre);
        }
        $versamenti = [];
        $messaggi = [];
        // imposte del quadro RM senza un codice tributo certo nell'archivio: versamento da inserire a mano
        foreach ($dichiarazione->modello !== ModelloDichiarativo::redditiPf ? [] : ['RX008001' => 'imposta sostitutiva sui proventi delle obbligazioni (RM32)', 'RX010001' => 'imposta sostitutiva sulla rivalutazione del TFR (RM91)',
            'RX013001' => 'imposta sostitutiva del riallineamento dei valori fiscali (RM39)', 'RX015001' => 'imposta sui redditi delle imprese estere partecipate (RM62)',
            'RX017001' => 'imposta sui proventi del noleggio occasionale di imbarcazioni (RM35)'] as $codice => $descrizione) {
            if ($q($codice) > 0) {
                $messaggi[] = ucfirst($descrizione) . ': ' . number_format($q($codice), 0, ',', '.') . ' euro da versare, delega da compilare a mano in Deleghe.';
            }
        }
        $rateazione = new RateazioneService($this->dataMapper);
        foreach ((new VersamentoModel($this->dataMapper))->getGenerati($soggetto, Dichiarazione::ORIGINE, $dichiarazione->getRiferimento()) as $precedente) {
            if ($precedente->pianoRateazione !== null) {
                $blocco = $rateazione->getMotivoBlocco($precedente->pianoRateazione);
                if ($blocco !== null) {
                    return ['I versamenti sono già rateizzati e il piano non si può più modificare (' . $blocco . '): nessuna nuova registrazione.'];
                }
                $rateazione->elimina($precedente->pianoRateazione);
            }
        }
        if ($differito) {
            $messaggi[] = 'Saldo e primo acconto differiti al ' . $giugno->format('d/m/Y') . ' con la maggiorazione dello 0,40%.';
        }
        foreach ($voci as [$sezione, $codice, $importo, $annoRiferimento, $scadenza, $ente, $descrizione]) {
            if (($importo <= 0) || (in_array($codice, self::CODICI_SOGLIA, true) && ($importo <= self::IMPORTO_MINIMO))) {
                continue;
            }
            if (($sezione !== SezioneF24::erario) && ($ente === null)) {
                $messaggi[] = $descrizione . ': domicilio fiscale non trovato nell\'Anagrafica, versamento da inserire a mano in Deleghe.';
                continue;
            }
            $versamento = new Versamento($this->dataMapper);
            $versamento->scadenza = $scadenza;
            $versamento->sezione = $sezione;
            $versamento->codiceTributo = $this->getCodiceTributo($sezione, $codice);
            $versamento->codiceEnte = $ente;
            $versamento->rateazione = $versamento->codiceTributo->formatoRateazione === '0000' ? null : '0101';
            $versamento->annoRiferimento = $annoRiferimento;
            $versamento->acconto = $sezione === SezioneF24::tributiLocali && ($codice === '3843');
            $versamento->saldo = $sezione === SezioneF24::tributiLocali && ($codice === '3844');
            $versamento->importoDebito = ($differito && ($scadenza === $giugno)) ? round($importo * 1.004, 2) : $importo;
            $versamento->descrizione = $descrizione . ' ' . $anno;
            $versamenti[] = $versamento;
        }
        $esito = (new ArchivioVersamenti($this->dataMapper))->registra($soggetto, Dichiarazione::ORIGINE, $dichiarazione->getRiferimento(), $versamenti);
        $messaggi[] = count($versamenti) === 0 ? 'Nessun versamento da registrare.'
                : sprintf('Registrati %d versamenti per € %s complessivi.', count($versamenti), number_format(array_sum(array_map(fn(Versamento $versamento) => $versamento->importoDebito, $versamenti)), 2, ',', '.'));
        $numeroRate = (int) $dichiarazione->numeroRate;
        if (($dichiarazione->modalitaSaldo === ModalitaSaldo::rate) || ($differito && ($numeroRate > 1))) {
            $originali = array_values(array_filter($esito->versamenti, fn(Versamento $versamento) => ($versamento->scadenza->format('Y-m-d') === $giugno->format('Y-m-d'))
                            && CalcoloRateazione::isRateizzabile($versamento)));
            if ($numeroRate < 2) {
                $messaggi[] = 'Indicare il numero delle rate (almeno 2): versamenti registrati in unica soluzione.';
            } elseif (count($originali) > 0) {
                $date = CalcoloRateazione::getDateProposte(CalcoloRateazione::getPrimaRata($giugno), $numeroRate);
                $rateazione->crea($soggetto, $originali, $date, 'Saldo e primo acconto ' . ($dichiarazione->modello === ModelloDichiarativo::modello730 ? '730 ' : 'Redditi ') . $anno . ' in ' . count($date) . ' rate');
                $messaggi[] = sprintf('Saldo e primo acconto ripartiti in %d rate mensili dal %s, con gli interessi (piano di rateazione in Deleghe).', count($date), $date[0]->format('d/m/Y'));
            }
        }
        return array_merge($messaggi, $esito->differenze);
    }

    /** Righi per l'F24 del 730-3 delle imposte sostitutive: codice tributo, anno (0 quello d'imposta, 1 il successivo), secondo acconto a novembre */
    private const SOSTITUTIVE_730 = [
        507 => ['1727', 0, false, 'Imposta sulle cripto-attività'], 508 => ['1728', 1, false, 'Primo acconto imposta sulle cripto-attività'],
        509 => ['1729', 1, true, 'Secondo o unico acconto imposta sulle cripto-attività'], 510 => ['4041', 0, false, 'IVIE'], 511 => ['4044', 1, false, 'Primo acconto IVIE'],
        512 => ['4045', 1, true, 'Secondo o unico acconto IVIE'], 513 => ['4043', 0, false, 'IVAFE'], 514 => ['4047', 1, false, 'Primo acconto IVAFE'],
        515 => ['4048', 1, true, 'Secondo o unico acconto IVAFE'], 516 => ['1242', 0, false, 'Imposta sostitutiva sui redditi di capitale di fonte estera'],
        517 => ['1838', 0, false, 'Imposta sostitutiva sulle mance'], 518 => ['1239', 0, false, 'Imposta sostitutiva sui proventi delle obbligazioni'],
        519 => ['1245', 0, false, 'Prelievo sui proventi da depositi a garanzia'], 520 => ['1684', 0, false, 'Addizionale su bonus e stock option'],
        521 => ['1847', 0, false, 'Imposta sostitutiva sul noleggio occasionale di imbarcazioni'], 522 => ['4040', 0, false, 'Imposta sui redditi da beni sequestrati'],
        523 => ['1856', 0, false, 'Imposta sostitutiva sulle lezioni private'], 524 => ['1854', 1, false, 'Primo acconto imposta sostitutiva sulle lezioni private'],
        525 => ['1855', 1, true, 'Secondo o unico acconto imposta sostitutiva sulle lezioni private'], 526 => ['1899', 0, false, 'Imposta sostitutiva dei pensionati esteri'],
        527 => ['1100', 0, false, 'Imposta sostitutiva sulle plusvalenze'], 528 => ['1715', 0, false, 'Imposta sostitutiva sulle plusvalenze delle cripto-attività'],
        529 => ['1863', 0, false, 'Imposta sostitutiva dei frontalieri svizzeri'],
    ];

    /** Crediti delle imposte sostitutive da usare in compensazione (colonna 4 dei righi per l'F24 del 730-3) */
    private const CREDITI_SOSTITUTIVE_730 = [507 => ['1727', 'Credito imposta sulle cripto-attività'], 510 => ['4041', 'Credito IVIE'], 513 => ['4043', 'Credito IVAFE'],
        516 => ['1242', 'Credito imposta sostitutiva sui redditi di capitale di fonte estera'], 517 => ['1838', 'Credito imposta sostitutiva sulle mance'],
        520 => ['1684', 'Credito addizionale su bonus e stock option'], 521 => ['1847', 'Credito imposta sostitutiva sul noleggio occasionale di imbarcazioni'],
        522 => ['4040', 'Credito imposta sui redditi da beni sequestrati'], 523 => ['1856', 'Credito imposta sostitutiva sulle lezioni private'],
        527 => ['1100', 'Credito imposta sostitutiva sulle plusvalenze']];

    /**
     * Versamenti del 730 con l'F24 dal prospetto di liquidazione: senza
     * sostituto saldo e acconti dei righi da 231 a 245 (circolare, par.
     * 18.8; nella congiunta i righi sommati dei due coniugi e le addizionali
     * del coniuge con un altro domicilio), sempre le imposte sostitutive a
     * debito (colonna 6 dei righi da 507 a 529), ciascuno dal proprio 730:
     * quello del coniuge della congiunta ha solo le sue imposte sostitutive.
     *
     * @return list<array{0: SezioneF24, 1: string, 2: float, 3: int, 4: SismaDate, 5: ?string, 6: string}>
     */
    private function getVoci730(Dichiarazione $dichiarazione, QuadriDichiarazione $quadri, SismaDate $giugno, SismaDate $novembre): array
    {
        $anno = $dichiarazione->anno;
        $altra = (new Proposta730($this->dataMapper))->getAltraDichiarazione($dichiarazione);
        $delConiuge = ($altra !== null) && ($dichiarazione->dichiarazioneConiuge === null);
        $coniuge = $altra === null ? null : new QuadriDichiarazione($altra, $this->dataMapper);
        $voci = [];
        if ($dichiarazione->senzaSostituto && !$delConiuge) {
            $righi = Liquidazione730::getVersamentiSenzaSostituto($quadri, $coniuge)['righi'];
            $codice = fn(?QuadriDichiarazione $q, int $rigo) => $q?->get(sprintf('PL%03d001', $rigo), 1) ?? $coniuge?->get(sprintf('PL%03d001', $rigo), 1);
            $regione = fn(?QuadriDichiarazione $q) => $codice($q, 92) === null ? null : sprintf('%02d', (int) $codice($q, 92));
            $voci = [
                [SezioneF24::erario, '4001', $righi[231], $anno, $giugno, null, 'Saldo IRPEF'],
                [SezioneF24::regioni, '3801', $righi[232], $anno, $giugno, $regione($quadri), 'Saldo addizionale regionale'],
                [SezioneF24::tributiLocali, '3844', $righi[233], $anno, $giugno, $codice($quadri, 93), 'Saldo addizionale comunale'],
                [SezioneF24::erario, '4033', $righi[234], $anno + 1, $giugno, null, 'Primo acconto IRPEF'],
                [SezioneF24::erario, '4200', $righi[235], $anno, $giugno, null, 'Acconto delle imposte sui redditi a tassazione separata'],
                [SezioneF24::tributiLocali, '3843', $righi[236], $anno + 1, $giugno, $codice($quadri, 97), 'Acconto addizionale comunale'],
                [SezioneF24::erario, '1816', $righi[237], $anno, $giugno, null, 'Imposta sostitutiva sui premi di risultato'],
                [SezioneF24::erario, '1842', $righi[238], $anno, $giugno, null, 'Saldo cedolare secca'],
                [SezioneF24::erario, '1840', $righi[239], $anno + 1, $giugno, null, 'Primo acconto cedolare secca'],
                [SezioneF24::regioni, '3801', $righi[241], $anno, $giugno, $regione($coniuge), 'Saldo addizionale regionale del coniuge'],
                [SezioneF24::tributiLocali, '3844', $righi[242], $anno, $giugno, $coniuge?->get('PL093001', 1), 'Saldo addizionale comunale del coniuge'],
                [SezioneF24::tributiLocali, '3843', $righi[243], $anno + 1, $giugno, $coniuge?->get('PL097001', 1), 'Acconto addizionale comunale del coniuge'],
                [SezioneF24::erario, '4034', $righi[244], $anno + 1, $novembre, null, 'Secondo o unico acconto IRPEF'],
                [SezioneF24::erario, '1841', $righi[245], $anno + 1, $novembre, null, 'Secondo o unico acconto cedolare secca'],
            ];
        }
        foreach (self::SOSTITUTIVE_730 as $rigo => [$codiceTributo, $successivo, $secondo, $descrizione]) {
            $voci[] = [SezioneF24::erario, $codiceTributo, (float) $quadri->getImporto(sprintf('PL%03d006', $rigo), 1), $anno + $successivo, $secondo ? $novembre : $giugno, null, $descrizione];
        }
        return array_map(fn(array $voce) => [$voce[0], $voce[1], (float) $voce[2], $voce[3], $voce[4], $voce[5], $voce[6]], $voci);
    }

    /**
     * Registra i crediti da compensare della colonna 5 del quadro RX.
     *
     * @return string[]
     */
    public function registraCrediti(Dichiarazione $dichiarazione, QuadriDichiarazione $quadri): array
    {
        $anno = $dichiarazione->anno;
        $soggetto = $dichiarazione->soggetto;
        $comune = self::getDomicilio($this->dataMapper, $soggetto, new \DateTimeImmutable($anno . '-01-01'));
        $voci = [
            [SezioneF24::erario, '4001', 'RX001005', null, 'Credito IRPEF'],
            [SezioneF24::regioni, '3801', 'RX002005', $this->getCodiceRegione($soggetto, $anno), 'Credito addizionale regionale'],
            [SezioneF24::tributiLocali, '3844', 'RX003005', $comune?->codiceCatastale, 'Credito addizionale comunale'],
            [SezioneF24::erario, '1842', 'RX004005', null, 'Credito cedolare secca'],
            [SezioneF24::erario, '1816', 'RX005005', null, 'Credito imposta sostitutiva sui premi di risultato'],
            [SezioneF24::erario, '1838', 'RX006005', null, 'Credito imposta sostitutiva sulle mance'],
            [SezioneF24::erario, '4041', 'RX025005', null, 'Credito IVIE'],
            [SezioneF24::erario, '4043', 'RX026005', null, 'Credito IVAFE'],
            [SezioneF24::erario, '1727', 'RX027005', null, 'Credito imposta sulle cripto-attività'],
            [SezioneF24::erario, '1100', 'RX020005', null, 'Credito imposta sostitutiva sulle plusvalenze'],
            [SezioneF24::erario, '1792', 'RX031005', null, 'Credito imposta sostitutiva forfetari'],
            [SezioneF24::erario, '4040', 'RX016005', null, 'Credito imposta sui redditi da pignoramento presso terzi'],
            [SezioneF24::erario, '1856', 'RX018005', null, 'Credito imposta sostitutiva sulle lezioni private'],
            [SezioneF24::erario, '1715', 'RX021005', null, 'Credito imposta sostitutiva sulle plusvalenze delle cripto-attività'],
        ];
        if (in_array($dichiarazione->modello, [ModelloDichiarativo::redditiSc, ModelloDichiarativo::redditiEnc], true)) {
            $voci = [[SezioneF24::erario, '2003', 'RX001005', null, 'Credito IRES']];
        }
        if ($dichiarazione->modello === ModelloDichiarativo::consolidato) {
            $voci = [[SezioneF24::erario, '2003', 'CN024003', null, 'Credito IRES del consolidato']];
        }
        if ($dichiarazione->modello === ModelloDichiarativo::modello730) {
            // 730: crediti per l'F24 del 730-3 (colonna 4 dei righi da 501 a 527, con la regione e il comune della colonna 3)
            $voci = [[SezioneF24::regioni, '3801', 'PL502004', $quadri->get('PL502003', 1) === null ? null : sprintf('%02d', (int) $quadri->get('PL502003', 1)), 'Credito addizionale regionale'],
                [SezioneF24::tributiLocali, '3844', 'PL503004', $quadri->get('PL503003', 1), 'Credito addizionale comunale']];
            foreach ([501 => ['4001', 'Credito IRPEF'], 504 => ['1842', 'Credito cedolare secca']] + self::CREDITI_SOSTITUTIVE_730 as $rigo => [$codice, $descrizione]) {
                $voci[] = [SezioneF24::erario, $codice, sprintf('PL%03d004', $rigo), null, $descrizione];
            }
        }
        if ($dichiarazione->modello === ModelloDichiarativo::irap) {
            $voci = [[SezioneF24::regioni, '3800', 'IR030001', $quadri->get('IR001001', 1) === null ? $this->getCodiceRegione($soggetto, $anno) : sprintf('%02d', (int) $quadri->get('IR001001', 1)), 'Credito IRAP']];
        }
        $messaggi = [];
        $creditoModel = new CreditoModel($this->dataMapper);
        foreach ($voci as [$sezione, $codice, $campo, $ente, $descrizione]) {
            $importo = (float) $quadri->getImporto($campo, 1);
            $riferimento = $dichiarazione->getRiferimento() . '-' . $codice;
            $credito = $this->getCredito($dichiarazione, $riferimento);
            if (($credito !== null) && ($creditoModel->getUtilizzato($credito) > 0)) {
                if (abs($credito->importo - $importo) >= 0.005) {
                    $messaggi[] = $descrizione . ' già utilizzato in F24: non aggiornato.';
                }
                continue;
            }
            $daPresentare = ($importo > self::LIMITE_CREDITO_LIBERO) && ($dichiarazione->dataPresentazione === null);
            if (($importo <= 0) || (in_array($codice, self::CODICI_SOGLIA, true) && ($importo <= self::IMPORTO_MINIMO)) || $daPresentare || (($sezione !== SezioneF24::erario) && ($ente === null))) {
                if ($credito !== null) {
                    $this->dataMapper->delete($credito);
                }
                if ($daPresentare) {
                    $messaggi[] = sprintf('%s di € %s oltre 5.000 euro: sarà registrato alla presentazione.', $descrizione, number_format($importo, 2, ',', '.'));
                }
                continue;
            }
            $credito ??= new Credito($this->dataMapper);
            $credito->studio = $dichiarazione->studio;
            $credito->soggetto = $soggetto;
            $credito->sezione = $sezione;
            $credito->codiceTributo = $this->getCodiceTributo($sezione, $codice);
            $credito->codiceEnte = $ente;
            $credito->rateazione = $credito->codiceTributo->formatoRateazione === '0000' ? null : '0101';
            $credito->annoRiferimento = $anno;
            $credito->importo = $importo;
            $credito->utilizzabileDal = match (true) {
                $importo > self::LIMITE_CREDITO_LIBERO => new SismaDate((new \DateTimeImmutable($dichiarazione->dataPresentazione->format('Y-m-d')))->modify('+10 days')->format('Y-m-d')),
                // 730: dalla consegna del 730 (prospetto di liquidazione)
                $dichiarazione->modello === ModelloDichiarativo::modello730 => $dichiarazione->dataConsegna ?? new SismaDate(($anno + 1) . '-06-01'),
                default => new SismaDate(($anno + 1) . '-01-01'),
            };
            $credito->descrizione = $descrizione . ' ' . $anno . ' da modello ' . ($dichiarazione->modello === ModelloDichiarativo::modello730 ? '730' : 'Redditi');
            $credito->origine = Dichiarazione::ORIGINE;
            $credito->riferimentoOrigine = $riferimento;
            $this->dataMapper->save($credito);
            $messaggi[] = sprintf('%s di € %s registrato in Deleghe, compensabile dal %s.', $descrizione, number_format($importo, 2, ',', '.'), $credito->utilizzabileDal->format('d/m/Y'));
        }
        return $messaggi;
    }

    /**
     * Elimina i crediti non ancora utilizzati (dichiarazione riportata in
     * bozza o eliminata).
     *
     * @return string[]
     */
    public function annullaCrediti(Dichiarazione $dichiarazione): array
    {
        $messaggi = [];
        $creditoModel = new CreditoModel($this->dataMapper);
        foreach ((new CreditoModel($this->dataMapper))->getElenco($dichiarazione->soggetto) as $credito) {
            if (($credito->origine === Dichiarazione::ORIGINE) && str_starts_with((string) $credito->riferimentoOrigine, $dichiarazione->getRiferimento() . '-')) {
                if ($creditoModel->getUtilizzato($credito) > 0) {
                    $messaggi[] = $credito->descrizione . ': già utilizzato, resta nell\'archivio.';
                } else {
                    $this->dataMapper->delete($credito);
                }
            }
        }
        return $messaggi;
    }

    private function getCredito(Dichiarazione $dichiarazione, string $riferimento): ?Credito
    {
        foreach ((new CreditoModel($this->dataMapper))->getElenco($dichiarazione->soggetto) as $credito) {
            if (($credito->origine === Dichiarazione::ORIGINE) && ($credito->riferimentoOrigine === $riferimento)) {
                return $credito;
            }
        }
        return null;
    }

    /**
     * Acconti versati per l'anno d'imposta (deleghe non in bozza), per
     * tipo: IRPEF (RN38), cedolare secca (LC1, col. 8), addizionale comunale
     * (RV11, col. 2), imposta sostitutiva dei forfetari (LM45).
     *
     * @return array<string, float>
     */
    /**
     * Acconti sull'imposta dovuta dell'anno, come per l'IRPEF: dovuti da 52
     * euro, primo acconto del 40 per cento (50 per i soggetti ISA) se supera
     * 103 euro, altrimenti tutto con il secondo.
     *
     * @return array{0: float, 1: float}
     */
    public static function acconti(float $base, bool $isa): array
    {
        if ($base < 52) {
            return [0.0, 0.0];
        }
        $primo = round($base * ($isa ? 0.5 : 0.4));
        return $primo > 103 ? [$primo, $base - $primo] : [0.0, $base];
    }

    /**
     * Versamenti in delega (non in bozza) con anno di riferimento $anno,
     * per codice tributo, dei codici indicati (es. acconti IRES 2001 e 2002).
     *
     * @param string[] $codici
     * @return array<string, float> codice => importo versato
     */
    public static function getVersatiPerCodici(DataMapper $dataMapper, Soggetto $soggetto, int $anno, array $codici): array
    {
        $versati = array_fill_keys($codici, 0.0);
        foreach ((new VersamentoModel($dataMapper))->getPerPeriodo($soggetto->studio, new SismaDate($anno . '-01-01'), new SismaDate($anno . '-12-31'), $soggetto) as $versamento) {
            if (($versamento->delega === null) || ($versamento->delega->stato === StatoDelega::bozza) || ($versamento->annoRiferimento !== $anno)) {
                continue;
            }
            if (in_array($versamento->codiceTributo?->codice, $codici, true)) {
                $versati[$versamento->codiceTributo->codice] += $versamento->importoDebito;
            }
        }
        return $versati;
    }

    public static function getAccontiVersati(DataMapper $dataMapper, Soggetto $soggetto, int $anno): array
    {
        $acconti = array_fill_keys(array_keys(self::ACCONTI), 0.0);
        foreach ((new VersamentoModel($dataMapper))->getPerPeriodo($soggetto->studio, new SismaDate($anno . '-01-01'), new SismaDate($anno . '-12-31'), $soggetto) as $versamento) {
            if (($versamento->delega === null) || ($versamento->delega->stato === StatoDelega::bozza) || ($versamento->annoRiferimento !== $anno)) {
                continue;
            }
            foreach (self::ACCONTI as $tipo => $codici) {
                if (in_array($versamento->codiceTributo?->codice, $codici, true)) {
                    $acconti[$tipo] += $versamento->importoDebito;
                }
            }
        }
        return $acconti;
    }

    /**
     * Domicilio fiscale alla data: indirizzo di domicilio fiscale o, in
     * mancanza, di residenza dell'Anagrafica.
     */
    public static function getDomicilio(DataMapper $dataMapper, Soggetto $soggetto, \DateTimeImmutable $data): ?Comune
    {
        $indirizzi = (new IndirizzoModel($dataMapper))->getVigentiAl($soggetto, $data);
        // per le società e gli enti il domicilio fiscale è la sede legale
        foreach ([TipoIndirizzo::domicilioFiscale, TipoIndirizzo::residenza, TipoIndirizzo::sedeLegale] as $tipo) {
            foreach ($indirizzi as $indirizzo) {
                if (($indirizzo->tipoIndirizzo === $tipo) && ($indirizzo->comune !== null)) {
                    return $indirizzo->comune;
                }
            }
        }
        return null;
    }

    /**
     * Codice della regione per l'F24 (lo stesso della tabella delle
     * addizionali regionali), dal domicilio al 1° gennaio dell'anno.
     */
    private function getCodiceRegione(Soggetto $soggetto, int $anno): ?string
    {
        $codice = self::getCodiceRegioneDomicilio($this->dataMapper, $soggetto, new \DateTimeImmutable($anno . '-01-01'));
        return $codice === null ? null : sprintf('%02d', $codice);
    }

    /**
     * Codice della regione (o provincia autonoma) del domicilio fiscale alla
     * data, nella tabella dei codici regione delle deleghe F24 e del modello
     * IRAP (1 Abruzzo ... 21 Veneto); null senza domicilio.
     */
    public static function getCodiceRegioneDomicilio(DataMapper $dataMapper, Soggetto $soggetto, \DateTimeImmutable $data): ?int
    {
        $rigo = RegioniVt::getRigo(self::getDomicilio($dataMapper, $soggetto, $data)?->siglaProvincia);
        return $rigo === null ? null : $rigo - 1;
    }

    private function getCodiceTributo(SezioneF24 $sezione, string $codice): \Deleghe\Application\Entities\CodiceTributo
    {
        $sezioneCodice = match ($sezione) {
            SezioneF24::regioni => SezioneCodiceTributo::regioni,
            SezioneF24::tributiLocali => SezioneCodiceTributo::tributiLocali,
            default => SezioneCodiceTributo::erario,
        };
        return (new CodiceTributoModel($this->dataMapper))->getByCodice($sezioneCodice, $codice)
                ?? throw new \InvalidArgumentException('Codice tributo ' . $codice . ' assente nelle tabelle di Deleghe F24.');
    }
}

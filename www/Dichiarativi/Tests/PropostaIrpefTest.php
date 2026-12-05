<?php

namespace Dichiarativi\Tests;

use Anagrafica\Application\Entities\Comune;
use Anagrafica\Application\Entities\Immobile;
use Anagrafica\Application\Entities\InterventoEdilizio;
use Anagrafica\Application\Entities\Soggetto;
use Anagrafica\Application\Enumerations\TipoCatasto;
use Anagrafica\Application\Enumerations\TipoDetrazioneEdilizia;
use Anagrafica\Application\Enumerations\TipoSoggetto;
use Dichiarativi\Application\Entities\CampoModello;
use Dichiarativi\Application\Entities\Dichiarazione;
use Dichiarativi\Application\Enumerations\FormatoCampo;
use Dichiarativi\Application\Enumerations\ModelloDichiarativo;
use Dichiarativi\Application\Services\QuadriDichiarazione;
use Dichiarativi\Application\Services\Redditi\PropostaAltriRedditi;
use Dichiarativi\Application\Services\Redditi\PropostaBonusEdilizi;
use Dichiarativi\Application\Services\Redditi\CalcoloCreditoEstero;
use Dichiarativi\Application\Services\Redditi\CalcoloIrpef;
use Dichiarativi\Application\Services\Redditi\CalcoloOneri;
use Dichiarativi\Application\Services\Redditi\CalcoloQuadroRm;
use Dichiarativi\Application\Services\Redditi\CalcoloQuadroRt;
use Dichiarativi\Application\Services\Redditi\PropostaCrediti;
use Dichiarativi\Application\Services\Redditi\PropostaImpresa;
use Dichiarativi\Application\Services\Redditi\PropostaIrpef;
use Dichiarativi\Application\Services\Redditi\PropostaPartecipazioni;
use Dichiarativi\Application\Services\TabelleRiferimento\TabelleDichiarativi;
use Telonio\Tests\SuiteTestCase;
use Telonio\Tests\TestResultSet;

/**
 * Quadri RN e RX dai redditi di lavoro dipendente (quadro RC) e dal
 * prospetto dei familiari a carico, con il catalogo reale del modello
 * Redditi PF 2026.
 */
class PropostaIrpefTest extends SuiteTestCase
{

    /** @var array<string, CampoModello>|null */
    private static ?array $catalogo = null;

    private function getCatalogo(): array
    {
        if (self::$catalogo === null) {
            self::$catalogo = [];
            foreach ((new TabelleDichiarativi())->leggi()['campi'] as $riga) {
                if (($riga['modello'] !== 'RPF') || ($riga['anno'] !== 2026)) {
                    continue;
                }
                $campo = new CampoModello($this->dataMapper);
                $campo->modello = ModelloDichiarativo::redditiPf;
                $campo->anno = 2026;
                $campo->codice = $riga['codice'];
                $campo->quadro = $riga['quadro'];
                $campo->descrizione = $riga['descrizione'];
                $campo->formato = $riga['formato'] === null ? null : FormatoCampo::from($riga['formato']);
                self::$catalogo[$campo->codice] = $campo;
            }
        }
        return self::$catalogo;
    }

    private function creaQuadri(array $valori): QuadriDichiarazione
    {
        $soggetto = new Soggetto($this->dataMapper);
        $soggetto->id = 100;
        $soggetto->studio = $this->creaStudio(1);
        $soggetto->tipoSoggetto = TipoSoggetto::personaFisica;
        $soggetto->nominativo = 'ROSSI MARIO';
        $soggetto->codiceFiscale = 'RSSMRA80A01H501U';
        $dichiarazione = new Dichiarazione($this->dataMapper);
        $dichiarazione->studio = $soggetto->studio;
        $dichiarazione->soggetto = $soggetto;
        $dichiarazione->modello = ModelloDichiarativo::redditiPf;
        $dichiarazione->anno = 2025;
        $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper, $this->getCatalogo());
        foreach ($valori as $codice => $valore) {
            $quadri->imposta($codice, $valore);
        }
        return $quadri;
    }

    public function testCreditoImposteEstere(): void
    {
        $quadri = $this->creaQuadri(['RN001005' => 40000, 'RN005001' => 10000, 'RN026001' => 8000,
            'CE001001' => '071', 'CE001002' => 2025, 'CE001003' => 1000, 'CE001004' => 350]);
        $this->assertSame([], CalcoloCreditoEstero::proponi($quadri, 2025));
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $this->assertSame(40000, $q('CE001005'));
        // quota di imposta lorda: 1.000 / 40.000 x 10.000 = 250, sotto l'imposta estera
        $this->assertSame(250, $q('CE001010'));
        $this->assertSame(250, $q('CE001011'));
        $this->assertSame(2025, $q('CE004001'));
        $this->assertSame(8000, $q('CE004003'));
        $this->assertSame(250, $q('CE004004'));
        $this->assertSame(250, $q('CE026001'));
        $this->assertSame(250, $q('RN029002'));
        // imposta estera oltre il 43 per cento del reddito estero
        $quadri->imposta('CE001004', 500);
        $this->assertCount(1, CalcoloCreditoEstero::proponi($quadri, 2025));
    }

    public function testCreditiDelQuadroCr(): void
    {
        // residui della dichiarazione dell'anno prima
        $precedenti = $this->creaQuadri(['RN047011' => 1200, 'RN047039' => 300]);
        $quadri = $this->creaQuadri([]);
        PropostaCrediti::proponiResidui($quadri, $precedenti);
        $this->assertSame(1200, $quadri->getImporto('CR007001', 1));
        $this->assertSame(3, $quadri->getImporto('CR031001', 1));
        $this->assertSame(300, $quadri->getImporto('CR031003', 1));
        // utilizzo fino all'imposta lorda meno le detrazioni: prima casa, poi mediazioni
        $quadri = $this->creaQuadri(['CR007001' => 3000, 'CR031001' => 16, 'CR031002' => 500, 'RN005001' => 2000]);
        PropostaCrediti::proponiUtilizzo($quadri);
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $this->assertSame(3000, $q('RN024001'));
        $this->assertSame(1000, $q('RN047011'));
        $this->assertSame(500, $q('RN024004'));
        $this->assertSame(500, $q('RN047014'));
        $this->assertSame(3500, $q('RN025001'));
    }

    public function testCreditiDellAnnoInSequenza(): void
    {
        // imposta netta 1.000: cultura (65% di 3.000 = 1.950, entro il 15% di 30.000, in tre rate da 650), scuola 500, sport bonus 200
        $quadri = $this->creaQuadri(['RN004001' => 30000, 'RN026001' => 1000, 'CR014001' => 3000, 'CR015001' => 500,
            'CR031001' => 3, 'CR031003' => 200]);
        $this->assertSame([], PropostaCrediti::proponiCreditiAnno($quadri));
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $this->assertSame(650, $q('RN030001'));
        $this->assertSame(650, $q('RN030003'));
        $this->assertNull($quadri->get('RN047026', 1));
        $this->assertSame(500, $q('RN030005'));
        $this->assertSame(350, $q('RN030006'));
        $this->assertSame(150, $q('RN047027'));
        $this->assertSame(200, $q('RN032004'));
        $this->assertNull($quadri->get('RN032005', 1));
        $this->assertSame(200, $q('RN047039'));

        // sisma Abruzzo, abitazione principale: rata di un ventesimo del credito, prima degli altri crediti
        $quadri = $this->creaQuadri(['RN004001' => 30000, 'RN026001' => 1000, 'CR010002' => 3, 'CR010003' => 30000, 'CR014001' => 3000]);
        PropostaCrediti::proponiRate($quadri);
        PropostaCrediti::proponiCreditiAnno($quadri);
        $this->assertSame(1500, $quadri->getImporto('CR010004', 1));
        $this->assertSame(1000, $quadri->getImporto('RN028001', 1));
        $this->assertSame(500, $quadri->getImporto('RN047021', 1));
        $this->assertNull($quadri->get('RN030003', 1));
        $this->assertSame(650, $quadri->getImporto('RN047026', 1));
    }

    public function testQuadroRm(): void
    {
        $quadri = $this->creaQuadri([
            // tassazione separata: indennità (RM1) ed eredità di diritti d'autore (RM5 codice 8, deduzione del 25 per cento e imposta di successione)
            'RM001001' => 'A', 'RM001002' => 2020, 'RM001003' => 5000, 'RM001004' => 5000,
            'RM005001' => 8, 'RM005002' => 2024, 'RM005003' => 10000, 'RM005004' => 500,
            // opzione per la tassazione ordinaria
            'RM002001' => 1, 'RM002002' => 2023, 'RM002003' => 3000, 'RM002004' => 300, 'RM002005' => true,
            'RM033001' => 1000, 'RM037001' => 10000,
            // frontaliere svizzero e pensionato estero con l'imposta sostitutiva
            'RM038001' => 50000, 'RM038002' => 6000, 'RM038003' => 300, 'RM054001' => 94, 'RM054002' => 24000, 'RM054003' => 26000,
            // pignoramento: ritenute oltre l'imposta, a credito
            'RM082001' => 1, 'RM082002' => 2000, 'RM082003' => 1, 'RM082004' => 23, 'RM082006' => 500]);
        CalcoloQuadroRm::proponi($quadri, false);
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $this->assertSame(12000, $q('RM021001'));
        $this->assertSame(2400, $q('RM021003'));
        $this->assertSame(3000, $q('RM022001'));
        $this->assertSame(300, $q('RM022002'));
        $this->assertSame(200, $q('RM033002'));
        $this->assertSame(1500, $q('RM037007'));
        $this->assertSame(600, $q('RM037010'));
        $this->assertSame(900, $q('RM037011'));
        $this->assertSame(460, $q('RM082005'));
        $this->assertSame(40, $q('RM082008'));
        $this->assertSame(200, $q('RX009001'));
        $this->assertSame(2400, $q('RX012001'));
        $this->assertSame([1200, 1200], [$q('RM038004'), $q('RX011001')]);
        $this->assertSame([1820, 1820], [$q('RM054004'), $q('RX019001')]);
        $this->assertSame(1500, $q('RX018001'));
        $this->assertSame(40, $q('RX016002'));
        $this->assertSame(40, $q('RX016005'));
    }

    public function testTotaliRedditiDiCapitaleECedolareDelRigoRl10(): void
    {
        $quadri = $this->creaQuadri(['RL001001' => 1, 'RL001002' => 1000, 'RL001003' => 260, 'RL002001' => 2, 'RL002002' => 500,
            'RL010003' => 1, 'RL010004' => 2000, 'RL010006' => 'IT058091C2X2Y4Z6W8']);
        $this->testAdapter->impostaSelectCallback(fn() => new TestResultSet([]));
        (new PropostaAltriRedditi($this->dataMapper))->proponi($quadri, $quadri->getDichiarazione()->soggetto, 2025);
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $this->assertSame(1500, $q('RL003002'));
        $this->assertSame(260, $q('RL003003'));
        $this->assertSame(2000, $q('RL010007'));
        // i redditi con la cedolare non vanno nel totale del rigo RL18
        $this->assertNull($quadri->get('RL018001', 1));
    }

    public function testQuadroRtSezioniInseriteAMano(): void
    {
        $quadri = $this->creaQuadri(['RT001001' => 1000, 'RT001002' => 3000, 'RT011001' => 10000, 'RT011002' => 4000,
            'RT024001' => 5000, 'RT024002' => 1000, 'RT031001' => 3000, 'RT031002' => 1000]);
        CalcoloQuadroRt::proponiTotali($quadri);
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $this->assertSame(2000, $q('RT051001'));
        $this->assertSame(6000, $q('RT052002'));
        // minusvalenza della sezione I (20 per cento) compensata per 0,7692 con la plusvalenza al 26 per cento
        $this->assertSame(1538, $q('RT071001'));
        $this->assertSame(4462, $q('RT072001'));
        $this->assertSame(1160, $q('RT073001'));
        $this->assertSame(1, $q('RT101005'));
        // partecipazioni qualificate 2009-2017: imponibile al 49,72 per cento; sezione IV per intero
        $this->assertSame(4000, $q('RT054002'));
        $this->assertSame(1989, $q('RT082002'));
        $this->assertSame(2000, $q('RT086001'));
    }

    public function testQuadroCeSezioneIIEsempioDelleIstruzioni(): void
    {
        // esempio delle istruzioni del quadro CE (fascicolo 3, sezione II-C)
        $quadri = $this->creaQuadri(['CE011001' => '071', 'CE012001' => 100, 'CE012002' => 90, 'CE012004' => -80, 'CE012005' => 10,
            'CE012006' => 30, 'CE012007' => 10, 'CE012008' => 10, 'CE013009' => 70]);
        CalcoloCreditoEstero::proponiSezioneII($quadri);
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $this->assertSame([170, 70, 70, 150], [$q('CE016001'), $q('CE016002'), $q('CE016003'), $q('CE016004')]);
        $this->assertSame([40, 0, 0, 10, 30, 10, 10], [$q('CE014002'), $q('CE014003'), $q('CE014004'), $q('CE014005'), $q('CE014006'), $q('CE014007'), $q('CE014008')]);
        $this->assertNull($quadri->get('CE015009', 1));
        $this->assertSame(70, $q('CE024001'));

        // sezione II-A: quota di imposta lorda 250 (1.000 / 4.000 x 1.000) contro 300 di imposta estera, eccedenza estera di 50
        $this->assertSame([0, 50], CalcoloCreditoEstero::eccedenze(1000, 300, 4000, 0, 1000));
        $this->assertSame([150, 0], CalcoloCreditoEstero::eccedenze(1000, 100, 4000, 0, 1000));
    }

    public function testPartecipazioniConIlConcordatoPreventivo(): void
    {
        // società in concordato: conta il reddito concordato (12.000) e la soglia minima (3.000); associazione sotto la soglia
        $quadri = $this->creaQuadri(['RH001001' => '09990010580', 'RH001002' => 1, 'RH001003' => 50, 'RH001004' => 9000,
            'RH00113A' => true, 'RH001014' => 12000, 'RH001016' => 3000,
            'RH002001' => '01234560785', 'RH002002' => 1, 'RH002003' => 20, 'RH002004' => -2000,
            'RH003001' => '01234980587', 'RH003002' => 2, 'RH003003' => 30, 'RH003004' => 400, 'RH003014' => 500, 'RH003016' => 1500]);
        (new PropostaPartecipazioni($this->dataMapper))->proponi($quadri);
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $this->assertSame(12000, $q('RH007002'));
        $this->assertSame(2000, $q('RH008001'));
        $this->assertSame(10000, $q('RH009002'));
        $this->assertSame(10000, $q('RH014001'));
        $this->assertSame(1500, $q('RH015001'));
    }

    public function testRedditoEsclusoPerICanoniNonPercepiti(): void
    {
        // canone 6.000, non percepiti 1.500: reddito da 5.700 (95 per cento) a 4.275
        $this->assertEqualsWithDelta(1425.0, PropostaCrediti::differenzaReddito(6000, 1500, 1000), 0.001);
        // rendita rivalutata 5.250: il reddito non scende sotto la rendita
        $this->assertEqualsWithDelta(450.0, PropostaCrediti::differenzaReddito(6000, 1500, 5000), 0.001);
        $this->assertEqualsWithDelta(0.0, PropostaCrediti::differenzaReddito(5000, 1500, 5000), 0.001);
    }

    public function testScaglioniPerAnno(): void
    {
        $this->assertEqualsWithDelta(7720.0, CalcoloIrpef::impostaLorda(30000, 2021), 0.001);
        $this->assertEqualsWithDelta(7400.0, CalcoloIrpef::impostaLorda(30000, 2023), 0.001);
        $this->assertEqualsWithDelta(7140.0, CalcoloIrpef::impostaLorda(30000, 2025), 0.001);
    }

    public function testTotaliPartecipazioni(): void
    {
        // righi RH inseriti a mano: impresa in utile e in perdita, associazione tra professionisti con ritenute, società semplice
        $quadri = $this->creaQuadri(['RH001001' => '09990010580', 'RH001002' => 1, 'RH001003' => 50, 'RH001004' => 9000,
            'RH002001' => '01234560785', 'RH002002' => 1, 'RH002003' => 20, 'RH002004' => -2000,
            'RH003001' => '01234980587', 'RH003002' => 2, 'RH003003' => 30, 'RH003004' => 3000, 'RH003009' => 600,
            'RH004001' => '09990010994', 'RH004002' => 4, 'RH004003' => 10, 'RH004004' => 1000]);
        (new PropostaPartecipazioni($this->dataMapper))->proponi($quadri);
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $this->assertSame(9000, $q('RH007002'));
        $this->assertSame(2000, $q('RH008001'));
        $this->assertSame(7000, $q('RH009002'));
        $this->assertSame(7000, $q('RH014001'));
        $this->assertSame(3000, $q('RH017001'));
        $this->assertSame(1000, $q('RH018001'));
        $this->assertSame(600, $q('RH019001'));
        // nel quadro RN: redditi di partecipazione e ritenute
        $this->testAdapter->impostaSelectCallback(fn() => new TestResultSet([]));
        (new PropostaIrpef($this->dataMapper))->proponi($quadri->getDichiarazione(), $quadri);
        $this->assertSame(11000, $q('RN001005'));
        $this->assertSame(600, $q('RN033004'));
    }

    public function testLavoratoreDipendente(): void
    {
        // RC a mano (nessuna Certificazione Unica in archivio): 30.000 euro a tempo indeterminato per tutto l'anno
        $quadri = $this->creaQuadri(['RC001001' => 2, 'RC001002' => 1, 'RC001003' => 30000, 'RC005006' => 30000, 'RC006001' => 365,
            'RC010001' => 6000, 'RC014005' => 1, 'RC014006' => 30000, 'RC014008' => 365, 'RC014009' => 2]);
        // certificazioni uniche, indirizzi (domicilio) e dati fiscali (ISA): nessuno
        $this->testAdapter->impostaSelectCallback(fn() => new TestResultSet([]));
        $avvisi = (new PropostaIrpef($this->dataMapper))->proponi($quadri->getDichiarazione(), $quadri);
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $this->assertSame(30000, $q('RN001005'));
        $this->assertSame(30000, $q('RN004001'));
        $this->assertSame(7140, $q('RN005001'));
        // 1.910 x 0,9090 + 65 e ulteriore detrazione di 1.000 euro (reddito tra 20.000 e 32.000)
        $this->assertSame(1801, $q('RN007001'));
        $this->assertSame(1000, $q('RN007005'));
        $this->assertSame(2801, $q('RN022001'));
        $this->assertSame(4339, $q('RN026001'));
        $this->assertSame(6000, $q('RN033004'));
        $this->assertSame(-1661, $q('RN034001'));
        $this->assertSame(1661, $q('RN046001'));
        $this->assertSame(1661, $q('RX001002'));
        $this->assertSame(1661, $q('RX001005'));
        $this->assertSame(0, $q('RN043001'));
        $this->assertNotEmpty(array_filter($avvisi, fn(string $avviso) => str_contains($avviso, 'domicilio fiscale')));
    }

    public function testGiorniDeiRapportiContemporanei(): void
    {
        $punti = \Dichiarativi\Application\Services\Redditi\PuntiCertificazioneUnica::class;
        // gennaio-giugno e aprile-dicembre: aprile, maggio e giugno (91 giorni) contati due volte
        $this->assertSame(91, $punti::getGiorniSovrapposti([[new \DateTimeImmutable('2025-01-01'), new \DateTimeImmutable('2025-06-30')], [new \DateTimeImmutable('2025-04-01'), null]], 2025));
        // rapporto iniziato negli anni precedenti, periodi consecutivi e senza sovrapposizione
        $this->assertSame(0, $punti::getGiorniSovrapposti([[new \DateTimeImmutable('2019-05-01'), new \DateTimeImmutable('2025-03-31')], [new \DateTimeImmutable('2025-04-01'), null]], 2025));
        $this->assertSame(62, $punti::getGiorniSovrapposti([[new \DateTimeImmutable('2025-01-01'), new \DateTimeImmutable('2025-12-31')], [new \DateTimeImmutable('2025-03-01'), new \DateTimeImmutable('2025-03-31')], [new \DateTimeImmutable('2025-10-01'), new \DateTimeImmutable('2025-10-31')]], 2025));
        $this->assertFalse($punti::leggi($punti::CODICE_PERIODO, '5'));
        $this->assertSame(2.0, $punti::leggi($punti::CODICE_PERIODO, '2'));

        // due Certificazioni Uniche contemporanee: 181 + 275 giorni, 91 in comune, rigo RC6 = 365
        $quadri = $this->creaQuadri([]);
        $soggetto = $quadri->getDichiarazione()->soggetto;
        $certificazioni = [];
        $valori = [];
        foreach ([1 => ['2025-01-01', '2025-06-30', 181, 15000.0], 2 => ['2025-04-01', null, 275, 20000.0]] as $id => [$inizio, $cessazione, $giorni, $reddito]) {
            $certificazione = new \Dichiarativi\Application\Entities\CertificazioneUnica($this->dataMapper);
            $certificazione->id = $id;
            $certificazione->studio = $soggetto->studio;
            $certificazione->soggetto = $soggetto;
            $certificazione->annoImposta = 2025;
            $certificazione->codiceFiscaleSostituto = '0123456078' . $id;
            $certificazione->denominazioneSostituto = 'SOSTITUTO ' . $id;
            $certificazione->inizioRapporto = new \SismaFramework\Orm\CustomTypes\SismaDate($inizio);
            $certificazione->cessazioneRapporto = $cessazione === null ? null : new \SismaFramework\Orm\CustomTypes\SismaDate($cessazione);
            $certificazioni[] = $certificazione;
            foreach ([$punti::INDETERMINATO => $reddito, $punti::GIORNI_LAVORO => (float) $giorni] as $punto => $importo) {
                $valore = new \Dichiarativi\Application\Entities\ValoreCertificazioneUnica($this->dataMapper);
                $valore->id = $id * 100 + $punto;
                $valore->certificazioneUnica = $certificazione;
                $valore->punto = $punto;
                $valore->valore = $importo;
                $valori[$id][] = $valore;
            }
        }
        $this->testAdapter->impostaSelectCallback(fn(string $cmd, array $bind = []) => new TestResultSet(match (true) {
            preg_match('/FROM\W+valore_certificazione_unica\W/', $cmd) === 1 => $valori[(int) (array_values($bind)[0] ?? 0)] ?? [],
            preg_match('/FROM\W+certificazione_unica\W/', $cmd) === 1 => $certificazioni,
            default => [],
        }));
        $metodo = new \ReflectionMethod(PropostaIrpef::class, 'proponiLavoro');
        $servizio = new PropostaIrpef($this->dataMapper);
        $metodo->invoke($servizio, $quadri, $soggetto, 2025);
        $this->assertSame(365, $quadri->getImporto('RC006001', 1));
        $this->assertSame(35000, $quadri->getImporto('RC005006', 1));
        $avvisi = (new \ReflectionProperty(PropostaIrpef::class, 'avvisi'))->getValue($servizio);
        $this->assertNotEmpty(array_filter($avvisi, fn(string $avviso) => str_contains($avviso, 'tolti 91 giorni')));
    }

    public function testPuntiParticolariDelleCertificazioni(): void
    {
        $punti = \Dichiarativi\Application\Services\Redditi\PuntiCertificazioneUnica::class;
        $quadri = $this->creaQuadri([]);
        $soggetto = $quadri->getDichiarazione()->soggetto;
        $certificazioni = [];
        foreach ([
            // frontaliere (12.000 euro lordi, 2.000 imponibili nel punto 1), premio di risultato, mance, erogazioni in natura, previdenza complementare,
            // assistenza fiscale 730, comparto sicurezza, impatriato, compensi ippici
            1 => [$punti::INDETERMINATO => 30000.0, $punti::FRONTALIERI_INDETERMINATO => 12000.0, $punti::GIORNI_LAVORO => 365, $punti::RITENUTE_IRPEF => 6000.0,
                $punti::PREMI_CODICE => 1, $punti::PREMI_SOSTITUTIVA => 2000.0, $punti::PREMI_RITENUTE => 100.0, $punti::PREMI_ORDINARIA => 1500.0,
                $punti::MANCE_REDDITO_TURISTICO => 20000.0, $punti::MANCE_SOSTITUTIVA => 7000.0, $punti::MANCE_RITENUTE => 350.0, $punti::EROGAZIONI_IN_NATURA => 800.0,
                $punti::CODICE_PREVIDENZA => 1, $punti::PREVIDENZA_DEDOTTA => 1000.0, $punti::PREVIDENZA_NON_DEDOTTA => 600.0,
                $punti::CREDITO_IRPEF_730 => 120.0, $punti::PRIMO_ACCONTO_IRPEF_730 => 200.0, $punti::SECONDO_ACCONTO_IRPEF_730 => 300.0, $punti::CREDITO_REGIONALE_730 => 30.0,
                $punti::COMPARTO_SICUREZZA_FRUITA => 300.0, $punti::COMPARTO_SICUREZZA_NON_FRUITA => 100.0, $punti::COMPARTO_SICUREZZA_SEPARATA => 50.0,
                $punti::CODICE_SOMME_ESCLUSE => 4, $punti::SOMME_ESCLUSE => 5000.0, $punti::COMPENSI_IPPICI => 18000.0],
            // pensione di orfano (1.500 euro lordi, 500 imponibili nel punto 3) e altre erogazioni in natura
            2 => [$punti::PENSIONE => 1500.0, $punti::PENSIONE_ORFANI => 1500.0, $punti::EROGAZIONI_IN_NATURA => 700.0],
        ] as $id => $valori) {
            $certificazione = new \Dichiarativi\Application\Entities\CertificazioneUnica($this->dataMapper);
            $certificazione->id = $id;
            $certificazione->soggetto = $soggetto;
            $certificazione->annoImposta = 2025;
            $certificazioni[] = [$certificazione, array_map('floatval', $valori)];
        }
        $this->testAdapter->impostaSelectCallback(fn() => new TestResultSet([]));
        $avvisi = (new PropostaIrpef($this->dataMapper))->proponi($quadri->getDichiarazione(), $quadri, null, new \Dichiarativi\Application\Services\Redditi\CertificazioniLavoro($certificazioni));
        $q = fn(string $codice, int $modulo = 1) => $quadri->getImporto($codice, $modulo);
        // righi: frontalieri lordi, resto del punto 1, orfani lordi, resto del punto 3 (nel secondo modulo)
        $this->assertSame([4, 1, 12000, 2, 1, 28000, 7, 0, 1500], [$q('RC001001'), $q('RC001002'), $q('RC001003'), $q('RC002001'), $q('RC002002'), $q('RC002003'), $q('RC003001'), $q('RC003002'), $q('RC003003')]);
        $this->assertSame([1, 1000], [$q('RC001001', 2), $q('RC001003', 2)]);
        // premio: 1.000 euro passano all'imposta sostitutiva (5% di 3.000 meno 100 trattenuti), da versare con il rigo RX5
        $this->assertSame([1, 1500, 2000, 100], [$q('RC004001'), $q('RC004002'), $q('RC004003'), $q('RC004004')]);
        $this->assertNotNull($quadri->get('RC004008', 1));
        $this->assertSame([1000, 50], [$q('RC004011'), $q('RC004012')]);
        $this->assertSame(50, $q('RX005001'));
        // mance: 1.000 euro oltre il 30% dei redditi del settore al reddito, eccedenza di imposta sostitutiva tra le ritenute del rigo RC10
        $this->assertSame([1000, 50], [$q('RC016008'), $q('RC016011')]);
        $this->assertSame(6050, $q('RC010001'));
        // erogazioni in natura di due datori di lavoro oltre 1.000 euro: tutte al reddito
        $this->assertSame([800, 700, 1500], [$q('RC017001'), $q('RC017001', 2), $q('RC017003')]);
        // quote esenti: frontalieri 10.000, orfani 1.000; somma dei redditi
        $this->assertSame([10000, 1000], [$q('RC005001'), $q('RC005003')]);
        $this->assertSame(42500 - 1000 + 1000 - 10000 - 1000 + 1500, $q('RC005006'));
        // compensi ippici: 15.000 euro esenti
        $this->assertSame([18000, 3, 15000, 3000], [$q('RC007002'), $q('RC007003'), $q('RC009001'), $q('RC009002')]);
        $this->assertSame(5000, $q('RC014004'));
        $this->assertSame([1000, 600], [$q('RP027001'), $q('RP027002')]);
        $this->assertSame(33000 + 3000, $q('RN001005'));
        // comparto sicurezza: 300 + 100 + 50 (entro 459) meno i 50 a tassazione separata
        $this->assertSame(400, $q('RN017001'));
        $this->assertSame([120, 500, 30], [$q('RN036002'), $q('RN038006'), $q('RV004003')]);
        $this->assertNotEmpty(array_filter($avvisi, fn(string $avviso) => str_contains($avviso, 'rigo RC4')));
    }

    public function testRiduzioneDellaPressioneFiscaleConDueCertificazioni(): void
    {
        $punti = \Dichiarativi\Application\Services\Redditi\PuntiCertificazioneUnica::class;
        $quadri = $this->creaQuadri([]);
        $certificazioni = [];
        // due rapporti a tempo determinato consecutivi, trattamento integrativo non spettante (codice 2), somma che non concorre al reddito erogata da entrambi
        foreach ([
            1 => ['2024-09-16', '2025-07-05', [$punti::DETERMINATO => 3144.48, $punti::GIORNI_LAVORO => 186, $punti::CODICE_TRATTAMENTO_INTEGRATIVO => 2,
                    $punti::TIPOLOGIA_RIDUZIONE => 1, $punti::REDDITI_ART_49 => 3144.48, $punti::GIORNI_RIDUZIONE => 186, $punti::CODICE_SOMMA_ESENTE => 1, $punti::SOMMA_ESENTE => 223.26]],
            2 => ['2025-07-14', '2025-09-30', [$punti::DETERMINATO => 5628.45, $punti::GIORNI_LAVORO => 79, $punti::CODICE_TRATTAMENTO_INTEGRATIVO => 2,
                    $punti::TIPOLOGIA_RIDUZIONE => 1, $punti::REDDITI_ART_49 => 5628.45, $punti::GIORNI_RIDUZIONE => 79, $punti::CODICE_SOMMA_ESENTE => 1, $punti::SOMMA_ESENTE => 270.17]],
        ] as $id => [$inizio, $cessazione, $valori]) {
            $certificazione = new \Dichiarativi\Application\Entities\CertificazioneUnica($this->dataMapper);
            $certificazione->id = $id;
            $certificazione->soggetto = $quadri->getDichiarazione()->soggetto;
            $certificazione->annoImposta = 2025;
            $certificazione->inizioRapporto = new \SismaFramework\Orm\CustomTypes\SismaDate($inizio);
            $certificazione->cessazioneRapporto = new \SismaFramework\Orm\CustomTypes\SismaDate($cessazione);
            $certificazioni[] = [$certificazione, array_map('floatval', $valori)];
        }
        $this->testAdapter->impostaSelectCallback(fn() => new TestResultSet([]));
        (new PropostaIrpef($this->dataMapper))->proponi($quadri->getDichiarazione(), $quadri, null, new \Dichiarativi\Application\Services\Redditi\CertificazioniLavoro($certificazioni));
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $this->assertSame([2, 1, 8773, 265, 1, 493], [$q('RC014001'), $q('RC014005'), $q('RC014006'), $q('RC014008'), $q('RC014009'), $q('RC014010')]);
        $this->assertSame(265, $q('RC006001'));
    }

    public function testCampioneDItaliaELavoriSocialmenteUtili(): void
    {
        $punti = \Dichiarativi\Application\Services\Redditi\PuntiCertificazioneUnica::class;
        $quadri = $this->creaQuadri([]);
        $certificazione = new \Dichiarativi\Application\Entities\CertificazioneUnica($this->dataMapper);
        $certificazione->id = 1;
        $certificazione->soggetto = $quadri->getDichiarazione()->soggetto;
        $certificazione->annoImposta = 2025;
        // 40.000 euro prodotti a Campione d'Italia e 10.000 fuori: abbattimento del 30% (12.000) portato al minimo di 26.000 euro
        $valori = [$punti::INDETERMINATO => 24000.0, $punti::CAMPIONE_INDETERMINATO => 40000.0, $punti::FUORI_CAMPIONE_INDETERMINATO => 10000.0, $punti::GIORNI_LAVORO => 365.0, $punti::RITENUTE_IRPEF => 4000.0];
        $this->testAdapter->impostaSelectCallback(fn() => new TestResultSet([]));
        (new PropostaIrpef($this->dataMapper))->proponi($quadri->getDichiarazione(), $quadri, null, new \Dichiarativi\Application\Services\Redditi\CertificazioniLavoro([[$certificazione, $valori]]));
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $this->assertSame([2, 1, 40000, 5], [$q('RC001001'), $q('RC001002'), $q('RC001003'), $q('RC001004')]);
        $this->assertSame([2, 10000, 0], [$q('RC002001'), $q('RC002003'), $q('RC002004')]);
        $this->assertSame(26000, $q('RC005002'));
        $this->assertSame(24000, $q('RC005006'));
        // imposta netta ridotta della metà in proporzione ai redditi agevolati netti (14.000 su 24.000)
        $netta = max(0, $q('RN005001') - $q('RN022001'));
        $this->assertSame($netta - (int) round($netta * 14000 / 24000 * 0.5), $q('RN026001'));

        // lavori socialmente utili (3.000 euro) con il reddito complessivo entro 9.296 euro: esenti
        $quadri = $this->creaQuadri([]);
        $certificazione->soggetto = $quadri->getDichiarazione()->soggetto;
        $valori = [$punti::LSU_QUOTA_ESENTE => 2000.0, $punti::LSU_QUOTA_IMPONIBILE => 1000.0, $punti::LSU_RITENUTE => 230.0, $punti::LSU_ADDIZIONALE_REGIONALE => 15.0, $punti::PENSIONE => 5000.0, $punti::GIORNI_PENSIONE => 365.0];
        $avvisi = (new PropostaIrpef($this->dataMapper))->proponi($quadri->getDichiarazione(), $quadri, null, new \Dichiarativi\Application\Services\Redditi\CertificazioniLavoro([[$certificazione, $valori]]));
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $this->assertSame([3000, 230, 15], [$q('RC005005'), $q('RC011001'), $q('RC012001')]);
        $this->assertSame(8000, $q('RC005006'));
        $this->assertSame(5000, $q('RN001005'));
        $this->assertNotEmpty(array_filter($avvisi, fn(string $avviso) => str_contains($avviso, 'lavori socialmente utili')));
    }

    public function testFamiliariETrattamentoIntegrativo(): void
    {
        // 12.000 euro, coniuge a carico per l'anno, trattamento integrativo non erogato
        $quadri = $this->creaQuadri(['RC001001' => 2, 'RC001002' => 1, 'RC001003' => 12000, 'RC005006' => 12000, 'RC006001' => 365,
            'RC010001' => 600, 'RC014001' => 2, 'RC014005' => 1, 'RC014006' => 12000, 'RC014008' => 365, 'RC014009' => 2,
            'FA001001' => true, 'FA001005' => 'BNCLRA82A41H501X', 'FA001006' => 12]);
        $this->testAdapter->impostaSelectCallback(fn() => new TestResultSet([]));
        (new PropostaIrpef($this->dataMapper))->proponi($quadri->getDichiarazione(), $quadri);
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $this->assertSame(2760, $q('RN005001'));
        // coniuge: 800 - 110 x 0,8 = 712
        $this->assertSame(712, $q('RN006001'));
        $this->assertSame(1955, $q('RN007001'));
        $this->assertSame(1200, $q('RN043001'));
        $this->assertSame(1200, $q('RN043002'));
        // somma esente del 5,3% su 12.000 euro (reddito fino a 20.000)
        $this->assertSame(636, $q('RN044001'));
        $this->assertSame(636, $q('RN044002'));
        // imposta netta 2.760 - 712 - 1.955 = 93; credito: ritenute oltre l'imposta, trattamento e somma esente
        $this->assertSame(93, $q('RN026001'));
        $this->assertSame(600 - 93 + 1200 + 636, $q('RN046001'));
    }

    public function testFigliConiugeMancanteEAltriFamiliari(): void
    {
        // 30.000 euro; primo figlio con la percentuale C, secondo figlio al 100%, un genitore convivente (G) e un fratello (P)
        $quadri = $this->creaQuadri(['RC001001' => 2, 'RC001002' => 1, 'RC001003' => 30000, 'RC005006' => 30000, 'RC006001' => 365, 'RC014005' => 2,
            'FA002001' => 'F', 'FA002005' => 'RSSMRC03C15H501Z', 'FA002006' => 12, 'FA002B07' => 'C', 'FA002010' => 12,
            'FA003001' => 'F', 'FA003005' => 'RSSGLI01P60H501Q', 'FA003006' => 12, 'FA003A07' => 100, 'FA003010' => 12,
            'FA004001' => 'G', 'FA004005' => 'RSSGNN50A01H501Q', 'FA004006' => 12, 'FA004A07' => 100,
            'FA005001' => 'P', 'FA005005' => 'RSSPLA75A01H501Q', 'FA005006' => 12, 'FA005A07' => 100]);
        $this->testAdapter->impostaSelectCallback(fn() => new TestResultSet([]));
        (new PropostaIrpef($this->dataMapper))->proponi($quadri->getDichiarazione(), $quadri);
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $this->assertNull($quadri->get('RN006001', 1));
        // due figli: quoziente (110.000 - 30.000) / 110.000 = 0,7272; primo figlio: la più favorevole tra 950 x 0,7272 = 690,84
        // e la detrazione del coniuge (690 + 20 di maggiorazione = 710); secondo figlio 690,84
        $this->assertSame((int) round(710 + 950 * 0.7272), $q('RN006002'));
        // solo l'ascendente convivente: 750 x 0,625; il fratello (P) non dà detrazione
        $this->assertSame(469, $q('RN006004'));
    }

    public function testPrevidenzaComplementareEntroILimiti(): void
    {
        // 3.000 euro esclusi dal sostituto, 800 ai fondi in squilibrio (interamente deducibili) e 4.000 da dedurre:
        // deducibili 7.747 - 3.000 - 800 - 2.582 = 1.365 (circolare 730, par. 11.4.2.7.2)
        $quadri = $this->creaQuadri(['RC001001' => 2, 'RC001002' => 1, 'RC001003' => 30000, 'RC005006' => 30000, 'RC006001' => 365, 'RC014005' => 2,
            'RP027001' => 3000, 'RP027002' => 4000, 'RP030002' => 500, 'RP029002' => 800]);
        $this->testAdapter->impostaSelectCallback(fn() => new TestResultSet([]));
        $avvisi = (new PropostaIrpef($this->dataMapper))->proponi($quadri->getDichiarazione(), $quadri);
        // familiari a carico oltre il limite
        $this->assertSame(1365 + 800, $quadri->getImporto('RP039001', 1));
        $this->assertNotEmpty(array_filter($avvisi, fn(string $avviso) => str_contains($avviso, 'rigo RP27: deducibili 1.365')));
        $this->assertNotEmpty(array_filter($avvisi, fn(string $avviso) => str_contains($avviso, 'rigo RP30: deducibili 0')));

        // fiscalmente a carico di altri (codice 1, reddito fino a 2.841 euro): entro il reddito imponibile
        $quadri = $this->creaQuadri(['RP027000' => 1, 'RP027002' => 3000, 'RP028001' => 100, 'RP028002' => 500]);
        $this->assertSame(['RP027002' => 1500, 'RP028002' => 500, 'RP029002' => 0, 'RP030002' => 0], CalcoloOneri::previdenzaDeducibile($quadri, 2000, 2000));
        // con il reddito di riferimento oltre 2.841 euro i limiti ordinari
        $this->assertSame(3000, CalcoloOneri::previdenzaDeducibile($quadri, 2000, 3000)['RP027002']);
    }

    public function testAltreRitenuteSubite(): void
    {
        // altre ritenute (RN33 col. 2) nel totale delle ritenute, altre trattenute dell'addizionale regionale (RV3 col. 1) nel trattenuto
        $quadri = $this->creaQuadri(['RC001001' => 2, 'RC001002' => 1, 'RC001003' => 30000, 'RC005006' => 30000, 'RC006001' => 365, 'RC014005' => 2,
            'RC010001' => 6000, 'RC010002' => 400, 'RN033002' => 500, 'RV003001' => 50]);
        $this->testAdapter->impostaSelectCallback(fn() => new TestResultSet([]));
        (new PropostaIrpef($this->dataMapper))->proponi($quadri->getDichiarazione(), $quadri);
        $this->assertSame([6500, 450], [$quadri->getImporto('RN033004', 1), $quadri->getImporto('RV003003', 1)]);
    }

    public function testOneriDetraibili(): void
    {
        // 30.000 euro: spese sanitarie 1.129 (1.000 oltre la franchigia, col. 2 del rigo RP15), istruzione 600 (col. 3), ONLUS 200 (col. 5)
        $quadri = $this->creaQuadri(['RC001001' => 2, 'RC001002' => 1, 'RC001003' => 30000, 'RC005006' => 30000, 'RC006001' => 365, 'RC014005' => 2,
            'RP001001' => 300, 'RP001002' => 1129, 'RP008001' => 12, 'RP008002' => 600, 'RP009001' => 61, 'RP009002' => 200,
            'RP021001' => 2000, 'RP026001' => 7, 'RP026002' => 900]);
        $this->testAdapter->impostaSelectCallback(fn() => new TestResultSet([]));
        (new PropostaIrpef($this->dataMapper))->proponi($quadri->getDichiarazione(), $quadri);
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $this->assertSame(1000, $q('RP015002'));
        $this->assertSame(600, $q('RP015003'));
        $this->assertSame(200, $q('RP015005'));
        $this->assertSame(1600 * 19 / 100 + 52, $q('RN013001'));
        // patologie esenti dei familiari non a carico (RP1 col. 1): franchigia già assorbita dalla col. 2
        $this->assertSame(57, $q('RN023001'));
        // deducibili: contributi 2.000 + codice 7 entro il 2% del reddito (600)
        $this->assertSame(2600, $q('RP039001'));
        $this->assertSame(2600, $q('RN003001'));

        // 90.000 euro senza figli: limite del riordino 14.000 x 0,50 = 7.000, imputato prima al 26% (ONLUS 5.000) e poi al 19% (2.000 su 3.533);
        // gli interessi del mutuo per l'abitazione principale (codice 7) non sono soggetti al riordino
        $quadri = $this->creaQuadri(['RC001001' => 2, 'RC001002' => 1, 'RC001003' => 90000, 'RC005006' => 90000, 'RC006001' => 365, 'RC014005' => 2,
            'RP007001' => 7, 'RP007002' => 3000, 'RP008001' => 61, 'RP008002' => 5000, 'RP009001' => 12, 'RP009002' => 900, 'RP010001' => 18, 'RP010002' => 2633]);
        $avvisi = (new PropostaIrpef($this->dataMapper))->proponi($quadri->getDichiarazione(), $quadri);
        $this->assertSame(3000 + 3533, $quadri->getImporto('RP015002', 1) + $quadri->getImporto('RP015003', 1));
        $this->assertSame(570 + 1300 + 380, $quadri->getImporto('RN013001', 1));

        // 150.000 euro con il riordino non automatizzato: limite 8.000 x 0,50 superato (avviso); ONLUS al 26% per il coefficiente (240.000 - 150.000) / 120.000
        $quadri = $this->creaQuadri(['RC001001' => 2, 'RC001002' => 1, 'RC001003' => 150000, 'RC005006' => 150000, 'RC006001' => 365, 'RC014005' => 2,
            'RP000001' => true, 'RP008001' => 61, 'RP008002' => 5000]);
        $avvisi = (new PropostaIrpef($this->dataMapper))->proponi($quadri->getDichiarazione(), $quadri);
        $this->assertSame(975, $quadri->getImporto('RN013001', 1));
        $this->assertNotEmpty(array_filter($avvisi, fn(string $avviso) => str_contains($avviso, 'non automatizzato')));
    }

    public function testImpresaFamiliare(): void
    {
        // tre collaboratori (due nel primo modulo, il terzo nel secondo) per il 45 per cento di 40.000 euro
        $quadri = $this->creaQuadri([]);
        $impresa = new PropostaImpresa($this->dataMapper);
        $collaboratori = [['codiceFiscale' => 'NRESRA70A41H501X', 'quota' => 20.0, 'nominativo' => 'NERI SARA'],
            ['codiceFiscale' => 'VRDLCU95A01H501X', 'quota' => 15.0, 'nominativo' => 'VERDI LUCA'],
            ['codiceFiscale' => 'VRDNNA98A41H501X', 'quota' => 10.0, 'nominativo' => 'VERDI ANNA']];
        $this->assertSame(8000 + 6000 + 4000, $impresa->imputaCollaboratori($quadri, $collaboratori, 40000, 'RG'));
        $this->assertSame('NRESRA70A41H501X', $quadri->get('RS006001', 1));
        $this->assertSame(6000, $quadri->getImporto('RS007003', 1));
        $this->assertSame('VRDNNA98A41H501X', $quadri->get('RS006001', 2));
        $this->assertSame(4000, $quadri->getImporto('RS006003', 2));
        // quadro di riferimento del prospetto in ogni modulo
        $this->assertSame('RG', $quadri->get('RS001001', 1));
        $this->assertSame('RG', $quadri->get('RS001001', 2));
        $this->assertSame([], $impresa->getAvvisi());

        // perdita: nessuna quota ai collaboratori; quote oltre il 49 per cento segnalate
        $quadri = $this->creaQuadri([]);
        $impresa = new PropostaImpresa($this->dataMapper);
        $collaboratori[0]['quota'] = 30.0;
        $this->assertSame(0, $impresa->imputaCollaboratori($quadri, $collaboratori, -5000, 'RG'));
        $this->assertNull($quadri->get('RS006003', 1));
        $this->assertSame(30.0, $quadri->getDecimale('RS006002', 1));
        $this->assertCount(2, $impresa->getAvvisi());
    }

    public function testPerditeImpresa(): void
    {
        // reddito 10.000, residui 9.000 in misura limitata e 3.000 in misura piena: 8.000 (80%) limitate e 2.000 piene
        $utilizzo = PropostaImpresa::utilizzaPerdite(10000, ['limitata' => 9000, 'piena' => 3000], false);
        $this->assertSame(8000, $utilizzo['limitata']);
        $this->assertSame(2000, $utilizzo['piena']);
        $this->assertSame([0, 1000], $utilizzo['rs12']);
        $this->assertSame([0, 1000], $utilizzo['rs13']);
        // perdita dell'anno nei primi tre periodi: misura piena, sommata ai residui
        $utilizzo = PropostaImpresa::utilizzaPerdite(-4000, ['limitata' => 500, 'piena' => 0], true);
        $this->assertSame([0, 500], $utilizzo['rs12']);
        $this->assertSame([4000, 4000], $utilizzo['rs13']);
        // senza la dichiarazione dell'anno prima: solo la perdita dell'anno
        $utilizzo = PropostaImpresa::utilizzaPerdite(-1500, null, false);
        $this->assertSame([1500, 1500], $utilizzo['rs12']);
        $this->assertSame([0, null], $utilizzo['rs13']);
        $this->assertSame(0, PropostaImpresa::utilizzaPerdite(5000, null, false)['limitata']);
    }

    public function testBonusEdilizi(): void
    {
        // righi inseriti a mano: recupero 2022 al 50% (rata 2.000) e 2025 sull'abitazione principale (codice 3, rata 3.000),
        // bonus mobili 2025 (rata 500), risparmio energetico 2025 al 36% (rata 1.000), ONLUS al 26% (5.000)
        $righi = ['RP041001' => 2022, 'RP041008' => 4, 'RP041009' => 20000, 'RP041010' => 2000, 'RP041011' => 1,
            'RP042001' => 2025, 'RP042007' => 3, 'RP042008' => 1, 'RP042009' => 30000, 'RP042010' => 3000, 'RP042011' => 1,
            'RP057001' => 1, 'RP057002' => 5000, 'RP057003' => 500,
            'RP061001' => 1, 'RP061002' => 2025, 'RP061007' => 1, 'RP061008' => 10000, 'RP061010' => 1000,
            'RP008001' => 61, 'RP008002' => 5000];
        $quadri = $this->creaQuadri(['RC001001' => 2, 'RC001002' => 1, 'RC001003' => 30000, 'RC005006' => 30000, 'RC006001' => 365, 'RC014005' => 2] + $righi);
        $this->testAdapter->impostaSelectCallback(fn() => new TestResultSet([]));
        (new PropostaIrpef($this->dataMapper))->proponi($quadri->getDichiarazione(), $quadri);
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $this->assertSame(5000, $q('RP048002'));
        $this->assertSame(2500, $q('RP049002'));
        $this->assertSame(500, $q('RP060001'));
        $this->assertSame(1000, $q('RP065011'));
        $this->assertSame(360, $q('RP066011'));
        $this->assertSame(2500, $q('RN014001'));
        $this->assertSame(250, $q('RN015001'));
        $this->assertSame(360, $q('RN016001'));
        $this->assertSame(1300, $q('RN013001'));

        // 90.000 euro senza figli: limite 7.000 imputato prima alle rate dell'anno al 50% (recupero 3.000, mobili 500), poi al 36%
        // (risparmio energetico 1.000) e infine al 26% (2.500 su 5.000); la rata del 2022 non è soggetta al riordino
        $quadri = $this->creaQuadri(['RC001001' => 2, 'RC001002' => 1, 'RC001003' => 90000, 'RC005006' => 90000, 'RC006001' => 365, 'RC014005' => 2] + $righi);
        (new PropostaIrpef($this->dataMapper))->proponi($quadri->getDichiarazione(), $quadri);
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $this->assertSame(2500, $q('RN014001'));
        $this->assertSame(250, $q('RN015001'));
        $this->assertSame(360, $q('RN016001'));
        $this->assertSame(650, $q('RN013001'));
        // 130.000 euro: limite 8.000 x 0,50 = 4.000 alle rate al 50% (3.000 di recupero e 500 di mobili), 500 al 36%, niente al 26%
        $quadri = $this->creaQuadri(['RC001001' => 2, 'RC001002' => 1, 'RC001003' => 130000, 'RC005006' => 130000, 'RC006001' => 365, 'RC014005' => 2] + $righi);
        (new PropostaIrpef($this->dataMapper))->proponi($quadri->getDichiarazione(), $quadri);
        $q = fn(string $codice) => $quadri->getImporto($codice, 1);
        $this->assertSame(2500, $q('RN014001'));
        $this->assertSame(250, $q('RN015001'));
        $this->assertSame(180, $q('RN016001'));
        $this->assertSame(0, $q('RN013001'));
        // i totali del quadro RP restano quelli ordinari
        $this->assertSame(1000, $q('RP065011'));
    }

    public function testRighiDallArchivioDegliInterventi(): void
    {
        $comune = new Comune($this->dataMapper);
        $comune->id = 1;
        $comune->codiceCatastale = 'H501';
        $immobile = new Immobile($this->dataMapper);
        $immobile->id = 7;
        $immobile->tipoCatasto = TipoCatasto::fabbricati;
        $immobile->comune = $comune;
        $immobile->foglio = '120';
        $immobile->particella = '45';
        $immobile->subalterno = '8';
        $crea = function (TipoDetrazioneEdilizia $tipo, int $anno, ?int $tipologia, ?int $codice, float $spesa, float $percentuale, int $rateazione, bool $condominio = false) use ($immobile): InterventoEdilizio {
            $intervento = new InterventoEdilizio($this->dataMapper);
            $intervento->immobile = $immobile;
            $intervento->tipo = $tipo;
            $intervento->anno = $anno;
            $intervento->tipologia = $tipologia;
            $intervento->codicePercentuale = $codice;
            $intervento->spesa = $spesa;
            $intervento->percentualeDetrazione = $percentuale;
            $intervento->rateazione = $rateazione;
            $intervento->condominio = $condominio;
            return $intervento;
        };
        $interventi = ['RE' => [$crea(TipoDetrazioneEdilizia::ristrutturazione, 2022, 5, 1, 50000, 110, 10), $crea(TipoDetrazioneEdilizia::ristrutturazione, 2025, null, 3, 30000, 50, 10, true)],
            'CR' => [], 'AR' => [$crea(TipoDetrazioneEdilizia::arredo, 2025, null, null, 5000, 50, 10)], 'EN' => [$crea(TipoDetrazioneEdilizia::risparmioEnergetico, 2024, 2, 2, 20000, 70, 10)]];
        // un rigo RP41 inserito a mano resta: gli interventi vanno nei righi successivi
        $quadri = $this->creaQuadri(['RP041001' => 2019, 'RP041008' => 7, 'RP041009' => 10000, 'RP041010' => 1000]);
        $bonus = new PropostaBonusEdilizi($this->dataMapper);
        (new \ReflectionProperty(PropostaBonusEdilizi::class, 'interventi'))->setValue($bonus, $interventi);
        (new \ReflectionProperty(PropostaBonusEdilizi::class, 'anno'))->setValue($bonus, 2025);
        $this->testAdapter->impostaSelectCallback(fn() => new TestResultSet([]));
        $this->assertSame(1, $bonus->getModuliNecessari());
        $bonus->proponiRighi($quadri, $quadri->getDichiarazione()->soggetto);
        $q = fn(string $codice) => $quadri->get($codice, 1);
        $this->assertSame('2019', $q('RP041001'));
        // superbonus 2022 in 10 rate dal 2023: terza rata di 5.000
        $this->assertSame('2022', $q('RP042001'));
        $this->assertSame('3', $q('RP042008'));
        $this->assertSame('5000', $q('RP042010'));
        $this->assertSame('1', $q('RP042011'));
        $this->assertSame('3', $q('RP043007'));
        $this->assertSame('3000', $q('RP043010'));
        $this->assertSame('2', $q('RP043011'));
        // dati catastali dell'immobile (n. 1) e casella "Condominio" per le parti comuni (n. 2)
        $this->assertSame('H501', $q('RP051003'));
        $this->assertSame('U', $q('RP051004'));
        $this->assertSame('120', $q('RP051006'));
        $this->assertSame('45', $q('RP051A07'));
        $this->assertSame('8', $q('RP051008'));
        $this->assertSame('2', $q('RP052001'));
        $this->assertSame('1', $q('RP052002'));
        $this->assertNull($q('RP052003'));
        $this->assertSame('1', $q('RP057001'));
        $this->assertSame('500', $q('RP057003'));
        $this->assertSame('2', $q('RP061007'));
        $this->assertSame('2000', $q('RP061010'));
        // non possiede l'immobile e non è il conduttore: avviso per il rigo RP53
        $this->assertNotEmpty(array_filter($bonus->getAvvisi(), fn(string $avviso) => str_contains($avviso, 'RP53')));

        // totali: 70% (risparmio energetico 2024) e 110% (superbonus), riordino solo per le spese del 2025
        $bonus->proponiTotali($quadri, 2025);
        $this->assertSame(1000 + 3000, $quadri->getImporto('RP048002', 1));
        $this->assertSame(5000, $quadri->getImporto('RP048010', 1));
        $this->assertSame(5500, $quadri->getImporto('RP049010', 1));
        $this->assertSame(2000, $quadri->getImporto('RP065004', 1));
        $this->assertSame(['50ri' => 3000.0, '50ar' => 500.0], $bonus->getEntitaRiordino());
        $this->assertSame(['RN014001' => 2000 + 5500, 'RN015001' => 250, 'RN016001' => 1400], $bonus->detrazioni(null));
    }

    public function testPerditeForfetarioELavoroAutonomo(): void
    {
        // forfetario con 10.000 euro di reddito netto, residui dell'anno prima: 9.000 in misura limitata (fino a 8.000) e 3.000 in misura piena (2.000)
        $quadri = $this->creaQuadri([]);
        $impresa = new PropostaImpresa($this->dataMapper);
        (new \ReflectionProperty(PropostaImpresa::class, 'perditePrecedenti'))->setValue($impresa, ['limitata' => 9000, 'piena' => 3000, 'lavoroAutonomo' => 0, 'vantaggio' => 0]);
        (new \ReflectionMethod(PropostaImpresa::class, 'proponiPerditeForfetario'))->invoke($impresa, $quadri, 10000, true);
        $this->assertSame(8000, $quadri->getImporto('LM037003', 1));
        $this->assertSame(2000, $quadri->getImporto('LM037004', 1));
        $this->assertSame(10000, $quadri->getImporto('LM037005', 1));
        $this->assertSame(10000, $quadri->getImporto('LM037002', 1));
        $this->assertNull($quadri->get('LM037001', 1));
        $this->assertCount(1, $impresa->getAvvisi());

        // perdita di lavoro autonomo oltre gli altri redditi: reddito complessivo pari a zero
        $quadri = $this->creaQuadri(['RC001001' => 2, 'RC001002' => 1, 'RC001003' => 20000, 'RC005006' => 20000, 'RC006001' => 365, 'RC014005' => 2,
            'RE025001' => -25000]);
        $this->testAdapter->impostaSelectCallback(fn() => new TestResultSet([]));
        $avvisi = (new PropostaIrpef($this->dataMapper))->proponi($quadri->getDichiarazione(), $quadri);
        $this->assertSame(0, $quadri->getImporto('RN001005', 1));
        $this->assertNotEmpty(array_filter($avvisi, fn(string $avviso) => str_contains($avviso, 'perdita eccedente')));
    }
}

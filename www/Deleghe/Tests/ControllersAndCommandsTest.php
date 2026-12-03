<?php

namespace Deleghe\Tests;

use Anagrafica\Application\Entities\Comune;
use Anagrafica\Application\Entities\ContoCorrente;
use Anagrafica\Application\Entities\Soggetto;
use Anagrafica\Application\Enumerations\Sesso;
use Anagrafica\Application\Enumerations\TipoSoggetto;
use Telonio\Tests\SuiteTestCase;
use Telonio\Tests\TestResultSet;
use Deleghe\Application\Controllers\CodiceTributoController;
use Deleghe\Application\Controllers\ContribuenteController;
use Deleghe\Application\Controllers\CreditoController;
use Deleghe\Application\Controllers\DelegaController;
use Deleghe\Application\Controllers\IntermediarioController;
use Deleghe\Application\Controllers\InvioTelematicoController;
use Deleghe\Application\Controllers\RavvedimentoController;
use Deleghe\Application\Controllers\SanzioneCivileController;
use Deleghe\Application\Controllers\TabelleF24Controller;
use Deleghe\Application\Controllers\VersamentoController;
use Deleghe\Application\Entities\CausaleContributo;
use Deleghe\Application\Entities\CodiceTabellaF24;
use Deleghe\Application\Entities\CodiceTributo;
use Deleghe\Application\Entities\Credito;
use Deleghe\Application\Entities\Delega;
use Deleghe\Application\Entities\Intermediario;
use Deleghe\Application\Entities\InvioTelematico;
use Deleghe\Application\Entities\Ravvedimento;
use Deleghe\Application\Entities\SanzioneCivile;
use Deleghe\Application\Entities\Versamento;
use Deleghe\Application\Enumerations\ModalitaUtilizzo;
use Deleghe\Application\Enumerations\ModelloF24;
use Deleghe\Application\Enumerations\ObbligoCampo;
use Deleghe\Application\Enumerations\SezioneCodiceTributo;
use Deleghe\Application\Enumerations\SezioneF24;
use Deleghe\Application\Enumerations\StatoDelega;
use Deleghe\Application\Enumerations\TabellaF24;
use Deleghe\Console\Commands\ModelliF24Command;
use Deleghe\Console\Commands\TabelleF24Command;
use Anagrafica\Application\Entities\Recapito;
use Anagrafica\Application\Enumerations\TipoRecapito;
use Deleghe\Application\Enumerations\CanaleConsegna;
use Deleghe\Application\Enumerations\CanalePagamento;
use Deleghe\Application\Services\MessaggioDelega;
use PHPMailer\PHPMailer\PHPMailer;
use Telonio\Application\Entities\CasellaPosta;
use Telonio\Application\Enumerations\CifraturaSmtp;
use Telonio\Application\Enumerations\TipoCasellaPosta;
use Telonio\Application\Services\Posta\InvioPosta;
use SismaFramework\Orm\HelperClasses\DataMapper;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaDateTime;

class ControllersAndCommandsTest extends SuiteTestCase
{

    private object $cattura;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->autenticaUtente($this->utenteCorrente);
        $this->cattura = $this->catturaRenderERouter();
    }

    private function accodaUtente(): void
    {
        $this->testAdapter->accodaSelect(new TestResultSet([$this->utenteCorrente]));
    }

    private function creaSoggettoTest(int $id = 1): Soggetto
    {
        $soggetto = new Soggetto($this->dataMapper);
        $soggetto->id = $id;
        $soggetto->studio = $this->studioPredefinito;
        $soggetto->tipoSoggetto = TipoSoggetto::personaFisica;
        $soggetto->codiceFiscale = 'RSSMRA80A01H501U';
        $soggetto->cognome = 'Rossi';
        $soggetto->nome = 'Mario';
        $soggetto->nominativo = 'Rossi Mario';
        $soggetto->sesso = Sesso::from('M');
        $soggetto->dataNascita = new SismaDate('1980-01-01');
        $comune = new Comune($this->dataMapper);
        $comune->id = 10;
        $comune->codiceCatastale = 'H501';
        $comune->denominazione = 'Roma';
        $comune->siglaProvincia = 'RM';
        $soggetto->comuneNascita = $comune;
        return $soggetto;
    }

    public function testCodiceTributoAndTabelleF24Controllers(): void
    {
        $ct = new CodiceTributo($this->dataMapper);
        $ct->id = 10;
        $ct->sezione = SezioneCodiceTributo::erario;
        $ct->codice = '4001';
        $ct->descrizione = 'IRPEF saldo';
        $ct->inUso = true;

        $this->accodaUtente();
        $this->testAdapter->accodaSelect(
                TestResultSet::conteggio(1),
                new TestResultSet([$ct]),
                new TestResultSet([$ct]),
        );
        $controller = new CodiceTributoController($this->dataMapper);
        $controller->index('4001', 'ER', false, 1);
        $this->assertSame('codiceTributo/index', $this->cattura->vista);

        $controller->cerca(SezioneCodiceTributo::erario, '40');
        $this->assertCount(1, $this->cattura->json);
        $this->assertSame(10, $this->cattura->json[0]['id']);

        // TabelleF24Controller
        $voce = new CodiceTabellaF24($this->dataMapper);
        $voce->id = 1;
        $voce->tabella = TabellaF24::regioni;
        $voce->codice = '08';
        $voce->descrizione = 'Lazio';
        $voce->inUso = true;

        $causale = new CausaleContributo($this->dataMapper);
        $causale->id = 2;
        $causale->ente = 'INPS';
        $causale->causale = 'DM10';
        $causale->descrizione = 'Dipendenti';
        $causale->inUso = true;

        $this->accodaUtente();
        $this->testAdapter->accodaSelect(
                new TestResultSet([$voce]),
                new TestResultSet([$causale]),
        );
        $tabController = new TabelleF24Controller($this->dataMapper);
        $tabController->voci(TabellaF24::regioni, 'la');
        $this->assertSame('08', $this->cattura->json[0]['id']);

        $tabController->causali('INPS', 'D');
        $this->assertSame('DM10', $this->cattura->json[0]['id']);
    }

    public function testContribuenteAndCreditoControllers(): void
    {
        $soggetto = $this->creaSoggettoTest();

        $this->accodaUtente();
        $this->testAdapter->accodaSelect(
                TestResultSet::conteggio(1),
                new TestResultSet([$soggetto]),
                new TestResultSet([]), // getDaVersare
                TestResultSet::conteggio(1), // bozze
                TestResultSet::conteggio(0), // confermate
                new TestResultSet([]), // show -> getDaVersare
                new TestResultSet([]), // show -> crediti
                new TestResultSet([]), // show -> deleghe
        );
        $contribController = new ContribuenteController($this->dataMapper);
        $contribController->index();
        $this->assertSame('contribuente/index', $this->cattura->vista);

        $contribController->show($soggetto, 'versamenti');
        $this->assertSame('contribuente/show', $this->cattura->vista);

        // CreditoController
        $this->accodaUtente();
        $credController = new CreditoController($this->dataMapper);
        // Sezione ELIDE non ammette crediti
        $credController->create($this->creaRequest(), $soggetto, SezioneF24::elide);
        $this->assertStringContainsString('contribuente/show/soggetto/1/vista/crediti', $this->cattura->redirectUrl);

        // GET create erario
        $credController->create($this->creaRequest(), $soggetto, SezioneF24::erario);
        $this->assertSame('credito/form', $this->cattura->vista);

        // delete credito non utilizzato
        $credito = new Credito($this->dataMapper);
        $credito->id = 5;
        $credito->studio = $this->studioPredefinito;
        $credito->soggetto = $soggetto;
        $credito->sezione = SezioneF24::erario;
        $this->testAdapter->impostaSelectCallback(fn() => TestResultSet::conteggio(0));
        $credController->delete($this->creaRequest([], [], [], 'POST', true), $credito);
        $this->assertStringContainsString('contribuente/show/soggetto/1/vista/crediti', $this->cattura->redirectUrl);
        $this->testAdapter->impostaSelectCallback(null);
    }

    public function testDelegaAndVersamentoControllers(): void
    {
        $soggetto = $this->creaSoggettoTest();
        $delega = new Delega($this->dataMapper);
        $delega->id = 10;
        $delega->studio = $this->studioPredefinito;
        $delega->soggetto = $soggetto;
        $delega->modello = ModelloF24::ordinario;
        $delega->scadenza = new SismaDate('2026-06-16');
        $delega->stato = StatoDelega::bozza;

        $this->accodaUtente();
        $delegaController = new DelegaController($this->dataMapper);
        $delegaController->index();
        $this->assertSame('contribuente/index', $this->cattura->redirectUrl);

        // show delega
        $this->testAdapter->accodaSelect(
                new TestResultSet([]), // getPerSezione
                new TestResultSet([]), // verifica -> getPerSezione
                new TestResultSet([]), // regioni
                new TestResultSet([]), // ravvedimenti
                new TestResultSet([]), // sanzioniCivili
                new TestResultSet([]), // daVersare
                new TestResultSet([]), // creditiDisponibili
        );
        $delegaController->show($delega);
        $this->assertSame('delega/show', $this->cattura->vista);

        // stampa delega
        $this->testAdapter->accodaSelect(
                new TestResultSet([]), // verifica -> getPerSezione
                new TestResultSet([]), // anteprima -> getPerSezione
                new TestResultSet([]), // getDomicilio
        );
        $delegaController->stampa($this->creaRequest([], [], [], 'GET'), $delega, false);
        $this->assertSame('delega/stampa', $this->cattura->vista);

        // delete delega in bozza
        $this->testAdapter->impostaSelectCallback(function (string $q) {
            return str_contains($q, 'COUNT') ? TestResultSet::conteggio(0) : new TestResultSet([]);
        });
        $delegaController->delete($this->creaRequest([], [], [], 'POST', true), $delega);
        $this->assertSame('contribuente/show/soggetto/1', $this->cattura->redirectUrl);
        $this->testAdapter->impostaSelectCallback(null);
        $delega->id = 10;

        // VersamentoController
        $this->accodaUtente();
        $versController = new VersamentoController($this->dataMapper);
        $versController->create($this->creaRequest(), $soggetto, SezioneF24::erario);
        $this->assertSame('versamento/form', $this->cattura->vista);

        $versController->aggiungi($this->creaRequest(), $delega, SezioneF24::elide);
        $this->assertSame('delega/show/delega/10', $this->cattura->redirectUrl);

        $versamento = new Versamento($this->dataMapper);
        $versamento->id = 30;
        $versamento->studio = $this->studioPredefinito;
        $versamento->soggetto = $soggetto;
        $versamento->delega = $delega;
        $versamento->scadenza = $delega->scadenza;
        $versamento->sezione = SezioneF24::erario;
        $versamento->importoDebito = 100.0;
        $versamento->importoCredito = 0.0;
        $versamento->detrazioneImu = null;

        $versController->rimuovi($this->creaRequest([], [], [], 'POST', true), $versamento);
        $this->assertNull($versamento->delega);
        $this->assertSame('delega/show/delega/10', $this->cattura->redirectUrl);
    }

    public function testDelegaPdfEInvioAlCliente(): void
    {
        $ambiente = getenv('MAIL_HOST');
        putenv('MAIL_HOST');
        try {
            $this->verificaPdfEInvio();
        } finally {
            putenv($ambiente === false ? 'MAIL_HOST' : 'MAIL_HOST=' . $ambiente);
        }
    }

    private function verificaPdfEInvio(): void
    {
        $soggetto = $this->creaSoggettoTest();
        $delega = new Delega($this->dataMapper);
        $delega->id = 10;
        $delega->studio = $this->studioPredefinito;
        $delega->soggetto = $soggetto;
        $delega->modello = ModelloF24::ordinario;
        $delega->scadenza = new SismaDate('2026-06-16');
        $delega->stato = StatoDelega::bozza;

        $pec = new CasellaPosta($this->dataMapper);
        $pec->id = 1;
        $pec->studio = $this->studioPredefinito;
        $pec->tipoCasella = TipoCasellaPosta::pec;
        $pec->host = 'smtps.pec.aruba.it';
        $pec->porta = 465;
        $pec->cifratura = CifraturaSmtp::sslTls;
        $pec->indirizzo = 'studio@pec.it';
        $recapiti = [];
        foreach ([[TipoRecapito::email, 'mario@example.com', false], [TipoRecapito::pec, 'altra@pec.it', false], [TipoRecapito::pec, 'mario.rossi@pec.it', true], [TipoRecapito::telefono, '061234567', true]] as $indice => [$tipo, $valore, $principale]) {
            $recapito = new Recapito($this->dataMapper);
            $recapito->id = $indice + 1;
            $recapito->soggetto = $soggetto;
            $recapito->tipoRecapito = $tipo;
            $recapito->valore = $valore;
            $recapito->principale = $principale;
            $recapiti[] = $recapito;
        }
        $this->testAdapter->impostaSelectCallback(function (string $query) use ($pec, $recapiti) {
            return match (true) {
                str_contains($query, 'casella_posta') => new TestResultSet([$pec]),
                str_contains($query, 'recapito') => new TestResultSet($recapiti),
                str_contains($query, 'COUNT') => TestResultSet::conteggio(0),
                default => new TestResultSet([]),
            };
        });
        $inviati = [];
        $esito = true;
        $this->accodaUtente();
        $controller = new class($this->dataMapper, $inviati, $esito) extends DelegaController {

            public function __construct(DataMapper $dataMapper, private array &$inviati, private bool &$esito)
            {
                parent::__construct($dataMapper);
            }

            #[\Override]
            protected function getInvioPosta(): InvioPosta
            {
                return new InvioPosta($this->dataMapper, function (PHPMailer $mailer): bool {
                    $this->inviati[] = $mailer;
                    return $this->esito && $mailer->preSend();
                });
            }
        };

        // PDF: le pagine della stampa sullo sfondo del modello ufficiale
        $controller->pdf($this->creaRequest([], [], [], 'GET'), $delega, true);
        $this->assertSame('delega/pdf', $this->cattura->vista);
        $this->assertStringStartsWith('%PDF-', $this->cattura->vars['contenuto']);
        $this->assertSame('F24_2026-06-16_RSSMRA80A01H501U.pdf', $this->cattura->vars['nomeFile']);

        // la bozza non si invia
        $this->assertFalse($delega->isInviabile());
        $controller->invia($this->creaRequest([], [], [], 'GET'), $delega);
        $this->assertSame('delega/show/delega/10', $this->cattura->redirectUrl);

        // form: solo la PEC è configurata, proposto l'indirizzo PEC principale del cliente
        $delega->stato = StatoDelega::confermata;
        $controller->invia($this->creaRequest([], [], [], 'GET'), $delega);
        $this->assertSame('delega/invia', $this->cattura->vista);
        $this->assertSame([TipoCasellaPosta::pec], $this->cattura->vars['caselle']);
        $this->assertSame(['mario.rossi@pec.it', 'altra@pec.it'], $this->cattura->vars['indirizzi'][TipoCasellaPosta::pec->value]);
        $this->assertSame(['mario@example.com'], $this->cattura->vars['indirizzi'][TipoCasellaPosta::email->value]);
        $this->assertSame(TipoCasellaPosta::pec, $this->cattura->vars['dati']['tipoCasella']);
        $this->assertSame('mario.rossi@pec.it', $this->cattura->vars['dati']['destinatario']);
        $this->assertSame('Modello F24 in scadenza il 16/06/2026 - Rossi Mario', $this->cattura->vars['dati']['oggetto']);
        $this->assertStringStartsWith('Gentile Mario Rossi,', $this->cattura->vars['dati']['testo']);
        $this->assertStringContainsString('entro il 16/06/2026', $this->cattura->vars['dati']['testo']);
        $this->assertTrue($this->cattura->vars['dati']['copie']);

        // dati non validi e casella e-mail non configurata: nessun invio
        $controller->invia($this->creaRequest(['tipoCasella' => 'E', 'destinatario' => 'non-valido', 'oggetto' => '', 'testo' => ' ']), $delega);
        $this->assertSame('delega/invia', $this->cattura->vista);
        $this->assertSame(['tipoCasella', 'destinatario', 'oggetto', 'testo'], array_keys($this->cattura->vars['erroriInvio']));
        $this->assertCount(0, $inviati);
        $this->assertSame(StatoDelega::confermata, $delega->stato);

        // invio rifiutato dal server: la delega resta confermata
        $esito = false;
        $controller->invia($this->creaRequest(['tipoCasella' => 'P', 'destinatario' => 'mario.rossi@pec.it', 'oggetto' => 'F24', 'testo' => 'Testo']), $delega);
        $this->assertArrayHasKey('invio', $this->cattura->vars['erroriInvio']);
        $this->assertSame(StatoDelega::confermata, $delega->stato);
        $this->assertNull($delega->dataConsegna);

        // invio riuscito via PEC: delega consegnata con data, canale e indirizzo
        $esito = true;
        $inviati = [];
        $controller->invia($this->creaRequest(['tipoCasella' => 'P', 'destinatario' => 'altra@pec.it', 'oggetto' => 'F24 giugno', 'testo' => "Riga 1\r\nRiga 2"]), $delega);
        $this->assertSame('delega/show/delega/10', $this->cattura->redirectUrl);
        $this->assertCount(1, $inviati);
        $this->assertSame([['altra@pec.it', '']], $inviati[0]->getToAddresses());
        $this->assertSame("Riga 1\nRiga 2", $inviati[0]->Body);
        $this->assertSame('F24_2026-06-16_RSSMRA80A01H501U.pdf', $inviati[0]->getAttachments()[0][1]);
        $this->assertSame(StatoDelega::consegnata, $delega->stato);
        $this->assertSame((new SismaDate())->format('Y-m-d'), $delega->dataConsegna->format('Y-m-d'));
        $this->assertSame(CanaleConsegna::pec, $delega->canaleConsegna);
        $this->assertSame('altra@pec.it', $delega->destinatarioConsegna);

        // la delega consegnata si può inviare di nuovo; annullando la consegna si toglie l'indirizzo
        $this->assertTrue($delega->isInviabile());
        $controller->stato($this->creaRequest(), $delega, StatoDelega::confermata);
        $this->assertNull($delega->destinatarioConsegna);
        $this->assertNull($delega->canaleConsegna);
        $this->testAdapter->impostaSelectCallback(null);

        $this->assertSame(CanaleConsegna::email, CanaleConsegna::daCasella(TipoCasellaPosta::email));
        $this->assertSame('PEC', CanaleConsegna::pec->getLabel());
    }

    /**
     * Elenco delle deleghe dello studio: ZIP dei PDF con la consegna al
     * cliente, cambio di stato massivo, consegna dalla stampa della delega.
     */
    public function testElencoZipEStatoMassivo(): void
    {
        $soggetto = $this->creaSoggettoTest();
        $deleghe = [];
        foreach ([11 => StatoDelega::confermata, 12 => StatoDelega::consegnata, 13 => StatoDelega::bozza] as $id => $stato) {
            $delega = new Delega($this->dataMapper);
            $delega->id = $id;
            $delega->studio = $this->studioPredefinito;
            $delega->soggetto = $soggetto;
            $delega->modello = ModelloF24::ordinario;
            $delega->scadenza = new SismaDate('2026-06-16');
            $delega->stato = $stato;
            $deleghe[$id] = $delega;
        }
        $deleghe[12]->dataConsegna = new SismaDate('2026-06-10');
        $deleghe[12]->canaleConsegna = CanaleConsegna::email;
        $this->testAdapter->impostaSelectCallback(function (string $query, array $valori) use ($deleghe) {
            if (preg_match('/FROM\s+`?delega`?\s/i', $query) !== 1) {
                return str_contains($query, 'COUNT') ? TestResultSet::conteggio(0) : new TestResultSet([]);
            }
            if (str_contains($query, 'COUNT')) {
                return TestResultSet::conteggio(count($deleghe));
            }
            if (str_contains($query, 'studio') === false) {
                foreach ($valori as $valore) {
                    if (is_int($valore) || ctype_digit((string) $valore)) {
                        return new TestResultSet(isset($deleghe[(int) $valore]) ? [$deleghe[(int) $valore]] : []);
                    }
                }
            }
            return new TestResultSet(array_values($deleghe));
        });
        $this->accodaUtente();
        $controller = new DelegaController($this->dataMapper);

        // elenco filtrato
        $controller->elenco('C', '2026-06-01', '2026-06-30');
        $this->assertSame('delega/elenco', $this->cattura->vista);
        $this->assertCount(3, $this->cattura->vars['voci']);
        $this->assertSame(StatoDelega::confermata, $this->cattura->vars['filtri']['stato']);
        $this->assertSame('2026-06-01', $this->cattura->vars['filtri']['dal']->format('Y-m-d'));
        $controller->elenco('tutti');
        $this->assertNull($this->cattura->vars['filtri']['stato']);
        $this->assertNull($this->cattura->vars['filtri']['dal']);

        // ZIP senza deleghe o con la consegna senza canale: si torna all'elenco senza cambiare nulla
        $controller->zip($this->creaRequest(['filtroStato' => 'C']));
        $this->assertSame('delega/elenco/stato/C', $this->cattura->redirectUrl);
        $controller->zip($this->creaRequest(['deleghe' => ['11'], 'consegna' => '1', 'canaleConsegnaZip' => '', 'filtroStato' => 'C', 'filtroDal' => '2026-06-01']));
        $this->assertSame('delega/elenco/stato/C/dal/2026-06-01', $this->cattura->redirectUrl);
        $this->assertSame(StatoDelega::confermata, $deleghe[11]->stato);

        // ZIP con la consegna: un PDF per delega (nome con un numero se ripetuto), la confermata diventa consegnata
        $controller->zip($this->creaRequest(['deleghe' => ['11', '13', '99'], 'copie' => '1', 'conferma' => '1', 'consegna' => '1', 'canaleConsegnaZip' => 'M', 'segnaleDownload' => 'abc123']));
        $this->assertSame('delega/pdf', $this->cattura->vista);
        $this->assertSame('application/zip', $this->cattura->vars['tipoContenuto']);
        $this->assertSame('abc123', $this->cattura->vars['segnaleDownload']);
        $this->assertMatchesRegularExpression('/^Deleghe_F24_\d{8}_\d{6}\.zip$/', $this->cattura->vars['nomeFile']);
        $file = tempnam(sys_get_temp_dir(), 'test-zip-');
        file_put_contents($file, $this->cattura->vars['contenuto']);
        $archivio = new \ZipArchive();
        $this->assertTrue($archivio->open($file));
        $nomi = [];
        for ($indice = 0; $indice < $archivio->numFiles; $indice++) {
            $nomi[] = $archivio->getNameIndex($indice);
            $this->assertStringStartsWith('%PDF-', $archivio->getFromIndex($indice));
        }
        $archivio->close();
        unlink($file);
        $this->assertSame(['F24_2026-06-16_RSSMRA80A01H501U.pdf', 'F24_2026-06-16_RSSMRA80A01H501U_2.pdf'], $nomi);
        $this->assertSame(StatoDelega::consegnata, $deleghe[11]->stato);
        $this->assertSame(CanaleConsegna::aMano, $deleghe[11]->canaleConsegna);
        $this->assertSame((new SismaDate())->format('Y-m-d'), $deleghe[11]->dataConsegna->format('Y-m-d'));
        $this->assertSame(StatoDelega::bozza, $deleghe[13]->stato);

        // stampa massiva: senza deleghe, oltre il massimo o con la consegna senza canale l'errore è nella pagina
        $controller->stampaMassiva($this->creaRequest(['segnaleDownload' => 'st01']));
        $this->assertSame('delega/stampaMassiva', $this->cattura->vista);
        $this->assertSame('Seleziona almeno una delega.', $this->cattura->vars['errore']);
        $this->assertSame([], $this->cattura->vars['fogli']);
        $this->assertSame('st01', $this->cattura->vars['segnaleDownload']);
        $controller->stampaMassiva($this->creaRequest(['deleghe' => array_map('strval', range(1, 101))]));
        $this->assertStringStartsWith('Selezionate 101 deleghe: se ne stampano al massimo 100', $this->cattura->vars['errore']);
        $controller->stampaMassiva($this->creaRequest(['deleghe' => ['13'], 'consegna' => '1', 'canaleConsegnaZip' => '']));
        $this->assertSame('Indicare il canale della consegna al cliente.', $this->cattura->vars['errore']);

        // stampa massiva con "conferma": le deleghe nell'ordine dell'elenco, la bozza con errori resta in bozza
        $controller->stampaMassiva($this->creaRequest(['deleghe' => ['13', '11'], 'copie' => '1', 'conferma' => '1']));
        $this->assertNull($this->cattura->vars['errore']);
        $fogli = $this->cattura->vars['fogli'];
        $this->assertSame([13, 11], array_map(fn(array $foglio) => $foglio['delega']->id, $fogli));
        $this->assertNotEmpty($fogli[0]['esito']->errori);
        $this->assertGreaterThan(1, count($fogli[1]['pagine']));
        $this->assertSame(StatoDelega::bozza, $deleghe[13]->stato);
        $this->assertSame('Stampate 2 deleghe: 0 bozze confermate, 1 bozze con la filigrana (errori da correggere).', $this->cattura->vars['riepilogo']);
        $controller->stampaMassiva($this->creaRequest(['deleghe' => ['11']]));
        $this->assertNull($this->cattura->vars['riepilogo']);
        $this->assertCount(1, $this->cattura->vars['fogli'][0]['pagine']);

        // quietanza massiva: per le deleghe consegnate serve il canale del pagamento
        $controller->statoMassivo($this->creaRequest(['deleghe' => ['11', '12', '13'], 'nuovoStato' => 'Q', 'filtroStato' => 'tutti', 'filtroDal' => '2026-06-01']));
        $this->assertSame('delega/elenco/stato/tutti/dal/2026-06-01', $this->cattura->redirectUrl);
        $this->assertSame(StatoDelega::consegnata, $deleghe[11]->stato);
        $controller->statoMassivo($this->creaRequest(['deleghe' => ['11', '12', '13'], 'nuovoStato' => 'Q', 'canalePagamento' => 'H', 'dataQuietanza' => '']));
        foreach ([11, 12] as $id) {
            $this->assertSame(StatoDelega::quietanzata, $deleghe[$id]->stato);
            $this->assertSame('2026-06-16', $deleghe[$id]->dataQuietanza->format('Y-m-d'));
            $this->assertSame(CanalePagamento::homeBanking, $deleghe[$id]->canalePagamento);
        }
        $this->assertSame(StatoDelega::bozza, $deleghe[13]->stato);

        // conferma massiva: la bozza senza versamenti ha errori e resta in bozza; nessun passaggio all'indietro
        $controller->statoMassivo($this->creaRequest(['deleghe' => ['13'], 'nuovoStato' => 'C']));
        $this->assertSame(StatoDelega::bozza, $deleghe[13]->stato);
        $controller->statoMassivo($this->creaRequest(['deleghe' => ['11'], 'nuovoStato' => 'B']));
        $this->assertSame(StatoDelega::quietanzata, $deleghe[11]->stato);
        $this->assertSame('delega/elenco/stato/tutti', $this->cattura->redirectUrl);

        // stampa della bozza con errori e "conferma": resta in bozza (stampa con la filigrana)
        $controller->stampa($this->creaRequest(['conferma' => '1', 'consegna' => '1', 'canaleConsegna' => 'M']), $deleghe[13]);
        $this->assertSame('delega/stampa', $this->cattura->vista);
        $this->assertSame(StatoDelega::bozza, $deleghe[13]->stato);
        $this->assertNull($deleghe[13]->dataConsegna);

        // stampa e PDF della delega confermata con "segna come consegnata"
        $deleghe[13]->stato = StatoDelega::confermata;
        $controller->pdf($this->creaRequest([], [], [], 'GET'), $deleghe[13], true);
        $this->assertSame(StatoDelega::confermata, $deleghe[13]->stato);
        $controller->stampa($this->creaRequest(['consegna' => '1', 'canaleConsegna' => 'X', 'segnaleDownload' => 'zz99']), $deleghe[13]);
        $this->assertSame('delega/stampa', $this->cattura->vista);
        $this->assertSame(StatoDelega::consegnata, $deleghe[13]->stato);
        $this->assertSame(CanaleConsegna::altro, $deleghe[13]->canaleConsegna);
        $this->assertSame('zz99', $this->cattura->vars['segnaleDownload']);
        $this->testAdapter->impostaSelectCallback(null);
    }

    public function testInvioMassivoAiClienti(): void
    {
        $ambiente = getenv('MAIL_HOST');
        putenv('MAIL_HOST');
        try {
            $this->verificaInvioMassivo();
        } finally {
            putenv($ambiente === false ? 'MAIL_HOST' : 'MAIL_HOST=' . $ambiente);
        }
    }

    private function verificaInvioMassivo(): void
    {
        $conRecapiti = $this->creaSoggettoTest();
        $senzaRecapiti = $this->creaSoggettoTest(2);
        $senzaRecapiti->nominativo = 'Bianchi Anna';
        $deleghe = [];
        foreach ([21 => [StatoDelega::confermata, $conRecapiti], 22 => [StatoDelega::bozza, $conRecapiti], 23 => [StatoDelega::consegnata, $conRecapiti], 24 => [StatoDelega::confermata, $senzaRecapiti]] as $id => [$stato, $soggetto]) {
            $delega = new Delega($this->dataMapper);
            $delega->id = $id;
            $delega->studio = $this->studioPredefinito;
            $delega->soggetto = $soggetto;
            $delega->modello = ModelloF24::ordinario;
            $delega->scadenza = new SismaDate('2026-07-16');
            $delega->stato = $stato;
            $deleghe[$id] = $delega;
        }
        $pec = new CasellaPosta($this->dataMapper);
        $pec->id = 1;
        $pec->studio = $this->studioPredefinito;
        $pec->tipoCasella = TipoCasellaPosta::pec;
        $pec->host = 'smtps.pec.aruba.it';
        $pec->porta = 465;
        $pec->cifratura = CifraturaSmtp::sslTls;
        $pec->indirizzo = 'studio@pec.it';
        $recapiti = [];
        foreach ([[TipoRecapito::email, 'mario@example.com', true], [TipoRecapito::pec, 'mario.rossi@pec.it', true]] as $indice => [$tipo, $valore, $principale]) {
            $recapito = new Recapito($this->dataMapper);
            $recapito->id = $indice + 1;
            $recapito->soggetto = $conRecapiti;
            $recapito->tipoRecapito = $tipo;
            $recapito->valore = $valore;
            $recapito->principale = $principale;
            $recapiti[] = $recapito;
        }
        $this->testAdapter->impostaSelectCallback(function (string $query, array $valori) use ($deleghe, $pec, $recapiti) {
            if (str_contains($query, 'casella_posta')) {
                return new TestResultSet(in_array(TipoCasellaPosta::email->value, $valori, true) ? [] : [$pec]);
            }
            if (str_contains($query, 'recapito')) {
                return new TestResultSet(in_array(1, array_map('intval', $valori), true) ? $recapiti : []);
            }
            if ((preg_match('/FROM\s+`?delega`?\s/i', $query) === 1) && (str_contains($query, 'COUNT') === false)) {
                foreach ($valori as $valore) {
                    if (is_numeric($valore) && isset($deleghe[(int) $valore])) {
                        return new TestResultSet([$deleghe[(int) $valore]]);
                    }
                }
                return new TestResultSet(array_values($deleghe));
            }
            return str_contains($query, 'COUNT') ? TestResultSet::conteggio(0) : new TestResultSet([]);
        });
        $inviati = [];
        $esito = true;
        $this->accodaUtente();
        $controller = new class($this->dataMapper, $inviati, $esito) extends DelegaController {

            public function __construct(DataMapper $dataMapper, private array &$inviati, private bool &$esito)
            {
                parent::__construct($dataMapper);
            }

            #[\Override]
            protected function getInvioPosta(): InvioPosta
            {
                return new InvioPosta($this->dataMapper, function (PHPMailer $mailer): bool {
                    $this->inviati[] = $mailer;
                    return $this->esito && $mailer->preSend();
                });
            }
        };

        // elenco: solo la PEC è configurata, modelli del messaggio proposti
        $controller->elenco('C');
        $this->assertSame([TipoCasellaPosta::pec], $this->cattura->vars['caselleConfigurate']);
        $this->assertSame(MessaggioDelega::MODELLO_TESTO, $this->cattura->vars['modelloTesto']);

        // segnaposto sconosciuto o casella non configurata: nessun invio
        $dati = ['deleghe' => ['21', '22', '23', '24'], 'regolaCasella' => 'PE', 'oggettoInvio' => 'F24 {scadenza}', 'testoInvio' => "Gentile {nome},\r\nimporto {importo} {iban}", 'confermaInvio' => '1', 'copieInvio' => '1', 'filtroStato' => 'C'];
        $controller->invioMassivo($this->creaRequest($dati));
        $this->assertSame('delega/elenco/stato/C', $this->cattura->redirectUrl);
        $controller->invioMassivo($this->creaRequest(['regolaCasella' => 'E', 'testoInvio' => 'Testo'] + $dati));
        $this->assertCount(0, $inviati);

        // invio riuscito via PEC alla delega confermata; bozza con errori, consegnata e cliente senza recapiti esclusi
        $dati['testoInvio'] = "Gentile {nome},\r\nimporto € {importo}.\r\n{studio}";
        $controller->invioMassivo($this->creaRequest($dati));
        $this->assertCount(1, $inviati);
        $this->assertSame([['mario.rossi@pec.it', '']], $inviati[0]->getToAddresses());
        $this->assertSame('F24 16/07/2026', $inviati[0]->Subject);
        $this->assertSame("Gentile Mario Rossi,\nimporto € 0,00.\n" . $this->studioPredefinito->denominazione, $inviati[0]->Body);
        $this->assertSame('F24_2026-07-16_RSSMRA80A01H501U.pdf', $inviati[0]->getAttachments()[0][1]);
        $this->assertSame(StatoDelega::consegnata, $deleghe[21]->stato);
        $this->assertSame(CanaleConsegna::pec, $deleghe[21]->canaleConsegna);
        $this->assertSame('mario.rossi@pec.it', $deleghe[21]->destinatarioConsegna);
        $this->assertSame(StatoDelega::bozza, $deleghe[22]->stato);
        $this->assertNull($deleghe[23]->destinatarioConsegna);
        $this->assertSame(StatoDelega::confermata, $deleghe[24]->stato);
        $this->assertNull($deleghe[24]->dataConsegna);

        // invio rifiutato dal server: la delega resta confermata
        $esito = false;
        $deleghe[21]->stato = StatoDelega::confermata;
        $deleghe[21]->dataConsegna = null;
        $controller->invioMassivo($this->creaRequest(['deleghe' => ['21']] + $dati));
        $this->assertCount(2, $inviati);
        $this->assertSame(StatoDelega::confermata, $deleghe[21]->stato);
        $this->assertNull($deleghe[21]->dataConsegna);
        $this->testAdapter->impostaSelectCallback(null);

        // segnaposto dei modelli
        $this->assertSame(['iban'], MessaggioDelega::getSegnapostoSconosciuti('{nome} {iban} {nome}'));
        $this->assertSame([], MessaggioDelega::getSegnapostoSconosciuti(MessaggioDelega::MODELLO_OGGETTO . MessaggioDelega::MODELLO_TESTO));
        $this->assertSame('Mario Rossi', MessaggioDelega::getNomeSaluto($senzaRecapiti));
    }

    public function testIntermediarioInvioRavvedimentoAndSanzioneControllers(): void
    {
        $soggetto = $this->creaSoggettoTest();
        $delega = new Delega($this->dataMapper);
        $delega->id = 10;
        $delega->studio = $this->studioPredefinito;
        $delega->soggetto = $soggetto;
        $delega->modello = ModelloF24::ordinario;
        $delega->scadenza = new SismaDate('2026-06-16');
        $delega->stato = StatoDelega::bozza;

        // IntermediarioController
        $this->accodaUtente();
        $this->testAdapter->accodaSelect(
                new TestResultSet([]), // index
                new TestResultSet([]), // create -> getPredefinito
        );
        $intController = new IntermediarioController($this->dataMapper);
        $intController->index();
        $this->assertSame('intermediario/index', $this->cattura->vista);
        $intController->create($this->creaRequest());
        $this->assertSame('intermediario/form', $this->cattura->vista);

        // InvioTelematicoController
        $this->accodaUtente();
        $invio = new InvioTelematico($this->dataMapper);
        $invio->id = 5;
        $invio->studio = $this->studioPredefinito;
        $invio->dataCreazione = new SismaDateTime('2026-06-15 10:00:00');
        $invio->nomeFile = 'F24_test.txt';
        $invio->contenuto = 'A...Z';

        $this->testAdapter->accodaSelect(
                new TestResultSet([$invio]), // index
                new TestResultSet([]), // create senza intermediari
                new TestResultSet([]), // show -> getByInvioTelematico
        );
        $invioController = new InvioTelematicoController($this->dataMapper);
        $invioController->index();
        $this->assertSame('invioTelematico/index', $this->cattura->vista);

        $invioController->create($this->creaRequest());
        $this->assertSame('intermediario/create', $this->cattura->redirectUrl);

        $invioController->show($invio);
        $this->assertSame('invioTelematico/show', $this->cattura->vista);

        // RavvedimentoController & SanzioneCivileController
        $this->accodaUtente();
        $this->testAdapter->accodaSelect(new TestResultSet([])); // descriviRegole
        $ravvController = new RavvedimentoController($this->dataMapper);
        $ravvController->create($this->creaRequest(), $delega, SezioneF24::erario);
        $this->assertSame('ravvedimento/form', $this->cattura->vista);

        $this->accodaUtente();
        $sanzController = new SanzioneCivileController($this->dataMapper);
        $sanzController->create($this->creaRequest(), $delega, SezioneF24::inps);
        $this->assertSame('sanzioneCivile/form', $this->cattura->vista);
    }

    public function testConsoleCommands(): void
    {
        $modelliCmd = new ModelliF24Command();
        $this->assertTrue($modelliCmd->checkCompatibility('modelli-f24'));
        $this->assertFalse($modelliCmd->checkCompatibility('altro'));

        $tabelleCmd = new TabelleF24Command();
        $this->assertTrue($tabelleCmd->checkCompatibility('tabelle-f24'));
        $this->assertFalse($tabelleCmd->checkCompatibility('altro'));
    }
}

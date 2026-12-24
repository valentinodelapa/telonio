<?php

namespace Oneri\Tests;

use Deleghe\Application\Entities\Intermediario;
use Oneri\Application\Controllers\ContribuenteOneriController;
use Oneri\Application\Controllers\DelegaPrecompilataController;
use Oneri\Application\Controllers\DocumentoRichiestoController;
use Oneri\Application\Controllers\PrecompilataController;
use Oneri\Application\Controllers\RaccoltaDocumentiController;
use Oneri\Application\Controllers\RichiestaPrecompilataController;
use Oneri\Application\Controllers\SpesaController;
use Oneri\Application\Entities\ContribuenteRichiesta;
use Oneri\Application\Entities\DelegaPrecompilata;
use Oneri\Application\Entities\DocumentoRichiesto;
use Oneri\Application\Entities\Precompilata;
use Oneri\Application\Entities\RaccoltaDocumenti;
use Oneri\Application\Entities\RichiestaPrecompilata;
use Oneri\Application\Entities\TipoSpesa;
use Oneri\Application\Entities\VocePrecompilata;
use Oneri\Application\Enumerations\ModelloPrecompilata;
use Oneri\Application\Enumerations\StatoDocumento;
use Oneri\Application\Enumerations\StatoRichiesta;
use Oneri\Application\Enumerations\TipoFirmaDelega;
use Oneri\Application\Enumerations\TipoRichiedente;
use SismaFramework\Core\Exceptions\AccessDeniedException;
use SismaFramework\Core\HelperClasses\Session;
use SismaFramework\Orm\CustomTypes\SismaDate;
use Telonio\Tests\TestResultSet;

class ControllersTest extends OneriTestCase
{

    private TipoSpesa $tipoSanitarie;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->autenticaUtente($this->utenteCorrente);
        $this->tipoSanitarie = $this->creaTipo(1, 'RP001002');
    }

    private function rispondi(array $perTabella = [], int $conteggio = 0): void
    {
        $this->testAdapter->impostaSelectCallback(function (string $query) use ($perTabella, $conteggio): TestResultSet {
            if (str_contains($query, 'FROM `utente`')) {
                return new TestResultSet([$this->utenteCorrente]);
            }
            if (str_contains($query, 'COUNT')) {
                return TestResultSet::conteggio($conteggio);
            }
            foreach ($perTabella as $tabella => $righe) {
                if (str_contains($query, 'FROM `' . $tabella . '`')) {
                    return new TestResultSet($righe);
                }
            }
            return new TestResultSet([]);
        });
    }

    public function testContribuenteIndexAndShow(): void
    {
        $cattura = $this->catturaRenderERouter();
        $this->rispondi(['soggetto' => [$this->contribuente], 'spesa' => [$this->creaSpesa($this->tipoSanitarie, 120.0)]], 1);
        $controller = new ContribuenteOneriController($this->dataMapper);

        $controller->index('', false, 1, 2025);
        $this->assertSame('contribuenteOneri/index', $cattura->vista);
        $this->assertSame(120.0, $cattura->vars['contribuenti'][0]['totale']);

        $controller->show($this->contribuente, 2025);
        $this->assertSame('contribuenteOneri/show', $cattura->vista);
        $this->assertCount(1, $cattura->vars['voci']);
        $this->assertNull($cattura->vars['raccolta']);
    }

    public function testSoggettoDiAltroStudioNonAutorizzato(): void
    {
        $this->catturaRenderERouter();
        $this->rispondi();
        $estraneo = $this->creaSoggettoFisico(200, $this->creaStudio(2), 'BNCLRA85M41F205X', 'BIANCHI', 'LAURA');

        $this->expectException(AccessDeniedException::class);
        (new ContribuenteOneriController($this->dataMapper))->show($estraneo, 2025);
    }

    public function testSpesaCreateUpdateDelete(): void
    {
        $cattura = $this->catturaRenderERouter();
        $this->rispondi(['tipo_spesa' => [$this->tipoSanitarie]]);
        $controller = new SpesaController($this->dataMapper);

        $controller->create($this->creaRequest(metodo: 'GET'), $this->contribuente, 2025);
        $this->assertSame('spesa/form', $cattura->vista);
        $this->assertArrayHasKey(1, $cattura->vars['tipiSpesa']);

        $controller->create($this->creaRequest(['tipoSpesa' => '1', 'importo' => '150,50', 'percentuale' => '100', 'metodoPagamento' => 'T', 'dataPagamento' => '2025-03-10']), $this->contribuente, 2025);
        $this->assertSame('contribuente-oneri/show/soggetto/100/anno/2025', $cattura->redirectUrl);

        $controller->create($this->creaRequest(['tipoSpesa' => '1', 'importo' => '10', 'percentuale' => '100', 'metodoPagamento' => 'T', 'riepilogativa' => '1', 'salvaENuova' => '1']), $this->contribuente, 2025);
        $this->assertSame('spesa/create/soggetto/100/anno/2025', $cattura->redirectUrl);

        $spesa = $this->creaSpesa($this->tipoSanitarie, 80.0);
        $spesa->id = 7;
        $controller->update($this->creaRequest(['tipoSpesa' => '1', 'importo' => '0', 'percentuale' => '100', 'metodoPagamento' => 'T', 'dataPagamento' => '2025-03-10']), $spesa);
        $this->assertSame('spesa/form', $cattura->vista);
        $this->assertTrue((bool) $cattura->vars['errors']->importoCustomMessage);

        $controller->delete($this->creaRequest(), $spesa);
        $this->assertSame('contribuente-oneri/show/soggetto/100/anno/2025', $cattura->redirectUrl);

        $controller->scarica($spesa);
        $this->assertSame('contribuente-oneri/show/soggetto/100/anno/2025', $cattura->redirectUrl);
    }

    public function testRaccoltaEDocumentiRichiesti(): void
    {
        $cattura = $this->catturaRenderERouter();
        $raccolta = new RaccoltaDocumenti($this->dataMapper);
        $raccolta->id = 3;
        $raccolta->studio = $this->studioPredefinito;
        $raccolta->soggetto = $this->contribuente;
        $raccolta->anno = 2025;
        $documento = new DocumentoRichiesto($this->dataMapper);
        $documento->id = 4;
        $documento->raccoltaDocumenti = $raccolta;
        $documento->descrizione = 'Spese sanitarie';
        $documento->tipoSpesa = $this->tipoSanitarie;
        $this->rispondi(['raccolta_documenti' => [$raccolta], 'documento_richiesto' => [$documento]]);

        $raccoltaController = new RaccoltaDocumentiController($this->dataMapper);
        $raccoltaController->show($this->creaRequest(metodo: 'GET'), $this->contribuente, 2025);
        $this->assertSame('raccoltaDocumenti/show', $cattura->vista);
        $this->assertSame(['totale' => 1, 'consegnati' => 0, 'aperti' => 1], $cattura->vars['conteggio']);

        $raccoltaController->show($this->creaRequest(['termineConsegna' => '2026-05-15']), $this->contribuente, 2025);
        $this->assertSame('raccolta-documenti/show/soggetto/100/anno/2025', $cattura->redirectUrl);
        $this->assertSame('2026-05-15', $raccolta->termineConsegna->format('Y-m-d'));

        $raccoltaController->proponi($this->creaRequest(), $this->contribuente, 2025);
        $this->assertSame('raccolta-documenti/show/soggetto/100/anno/2025', $cattura->redirectUrl);

        $raccoltaController->stampa($this->contribuente, 2025);
        $this->assertSame('raccoltaDocumenti/stampa', $cattura->vista);
        $this->assertCount(1, $cattura->vars['documenti']);

        $documentoController = new DocumentoRichiestoController($this->dataMapper);
        $documentoController->create($this->creaRequest(metodo: 'GET'), $this->contribuente, 2025);
        $this->assertSame('documentoRichiesto/form', $cattura->vista);

        $documentoController->stato($this->creaRequest(['stato' => StatoDocumento::consegnato->value]), $documento);
        $this->assertSame(StatoDocumento::consegnato, $documento->stato);
        $this->assertNotNull($documento->dataConsegna);

        $documentoController->stato($this->creaRequest(['stato' => StatoDocumento::nonDisponibile->value]), $documento);
        $this->assertNull($documento->dataConsegna);

        $documentoController->delete($this->creaRequest(), $documento);
        $this->assertSame('raccolta-documenti/show/soggetto/100/anno/2025', $cattura->redirectUrl);
    }

    public function testDelegaRichiedeIlPdf(): void
    {
        $cattura = $this->catturaRenderERouter();
        $this->rispondi();
        $controller = new DelegaPrecompilataController($this->dataMapper);

        $controller->create($this->creaRequest(metodo: 'GET'), $this->contribuente, 2025);
        $this->assertSame('delegaPrecompilata/form', $cattura->vista);

        $controller->create($this->creaRequest(['numero' => 'abc123', 'dataConferimento' => '2026-01-15', 'tipoFirma' => TipoFirmaDelega::digitale->value]), $this->contribuente, 2025);
        $this->assertSame('delegaPrecompilata/form', $cattura->vista);
        $this->assertStringContainsString('PDF', $this->messaggi()[0]['testo']);

        $delega = $this->creaDelega();
        $this->rispondi([], 1);
        $controller->delete($this->creaRequest(), $delega, 2025);
        $this->assertSame('warning', array_last($this->messaggi())['tipo']);
    }

    public function testRichiestaPrecompilata(): void
    {
        $cattura = $this->catturaRenderERouter();
        $richiesta = $this->creaRichiesta();
        $contribuente = new ContribuenteRichiesta($this->dataMapper);
        $contribuente->id = 9;
        $contribuente->richiestaPrecompilata = $richiesta;
        $contribuente->soggetto = $this->contribuente;
        $contribuente->delegaPrecompilata = $this->creaDelega();
        $this->rispondi(['richiesta_precompilata' => [$richiesta], 'contribuente_richiesta' => [$contribuente]]);
        $controller = new RichiestaPrecompilataController($this->dataMapper);

        $controller->index();
        $this->assertSame('richiestaPrecompilata/index', $cattura->vista);

        $controller->create($this->creaRequest(metodo: 'GET'));
        $this->assertSame('richiestaPrecompilata/form', $cattura->vista);

        $controller->show($richiesta);
        $this->assertSame('richiestaPrecompilata/show', $cattura->vista);
        $this->assertCount(1, $cattura->vars['contribuenti']);

        $controller->scarica($richiesta);
        $this->assertSame('richiestaPrecompilata/show', $cattura->ultimaVista);
        $this->assertSame('richiesta-precompilata/show/richiesta/5', $cattura->redirectUrl);

        $controller->inviata($this->creaRequest(['protocollo' => '26011512345678901']), $richiesta);
        $this->assertSame(StatoRichiesta::inviata, $richiesta->stato);
        $this->assertSame('26011512345678901', $richiesta->protocollo);

        $messaggiPrimaDiTogliere = count($this->messaggi());
        $controller->togli($this->creaRequest(), $contribuente);
        $this->assertCount($messaggiPrimaDiTogliere, $this->messaggi());

        $controller->riportaBozza($this->creaRequest(), $richiesta);
        $this->assertSame(StatoRichiesta::bozza, $richiesta->stato);
        $this->assertNull($richiesta->protocollo);

        $controller->delete($this->creaRequest(), $richiesta);
        $this->assertSame('richiesta-precompilata/index', $cattura->redirectUrl);
    }

    public function testAnnullamentoDellaRichiesta(): void
    {
        $cattura = $this->catturaRenderERouter();
        $this->rispondi();
        $richiesta = $this->creaRichiesta();
        $richiesta->cellulare = '3331234567';
        $controller = new RichiestaPrecompilataController($this->dataMapper);

        $controller->inviata($this->creaRequest(['protocollo' => '123']), $richiesta);
        $this->assertSame(StatoRichiesta::bozza, $richiesta->stato);
        $this->assertSame('warning', array_last($this->messaggi())['tipo']);

        $controller->inviata($this->creaRequest(['protocollo' => '26042012345678901']), $richiesta);
        $controller->annullamento($richiesta);
        $this->assertSame('danger', array_last($this->messaggi())['tipo']);
        $controller->annullata($this->creaRequest(), $richiesta);
        $this->assertSame(StatoRichiesta::inviata, $richiesta->stato);

        $controller->riportaBozza($this->creaRequest(), $richiesta);
        $controller->inviata($this->creaRequest(['protocollo' => '26042012345678901-000001']), $richiesta);
        $this->assertTrue($richiesta->isAnnullabile());
        $controller->annullamento($richiesta);
        $this->assertSame('commonParts/scarica', $cattura->vista);
        $this->assertStringEndsWith('_annullamento.txt', $cattura->vars['nomeFile']);
        $this->assertSame(3 * 1900, strlen($cattura->vars['contenuto']));

        $controller->annullata($this->creaRequest(), $richiesta);
        $this->assertSame(StatoRichiesta::annullata, $richiesta->stato);
        $this->assertFalse($richiesta->isModificabile());
    }

    public function testRichiestaDiAltroStudioNonAutorizzata(): void
    {
        $this->catturaRenderERouter();
        $this->rispondi();
        $richiesta = $this->creaRichiesta();
        $richiesta->studio = $this->creaStudio(2);

        $this->expectException(AccessDeniedException::class);
        (new RichiestaPrecompilataController($this->dataMapper))->show($richiesta);
    }

    public function testPrecompilataImportaConfrontaIntegra(): void
    {
        $cattura = $this->catturaRenderERouter();
        $precompilata = new Precompilata($this->dataMapper);
        $precompilata->id = 11;
        $precompilata->studio = $this->studioPredefinito;
        $precompilata->soggetto = $this->contribuente;
        $precompilata->anno = 2025;
        $precompilata->nomeFile = 'precompilata.xml';
        $voce = new VocePrecompilata($this->dataMapper);
        $voce->precompilata = $precompilata;
        $voce->tipoSpesa = $this->tipoSanitarie;
        $voce->importo = 300.0;
        $this->rispondi(['voce_precompilata' => [$voce], 'spesa' => [$this->creaSpesa($this->tipoSanitarie, 100.0)]]);
        $controller = new PrecompilataController($this->dataMapper);

        $controller->importa($this->creaRequest(metodo: 'GET'));
        $this->assertSame('precompilata/importa', $cattura->vista);
        $this->assertSame([], $cattura->vars['esiti']);

        $controller->importa($this->creaRequest([], metodo: 'POST'));
        $this->assertSame('warning', $this->messaggi()[0]['tipo']);

        $controller->show($precompilata);
        $this->assertSame('precompilata/show', $cattura->vista);
        $this->assertSame(200.0, $cattura->vars['righe'][0]['differenza']);

        $controller->integra($this->creaRequest(), $precompilata);
        $this->assertSame('precompilata/show/precompilata/11', $cattura->redirectUrl);
        $this->assertStringContainsString('Integrate 1', array_last($this->messaggi())['testo']);

        $controller->delete($this->creaRequest(), $precompilata);
        $this->assertSame('contribuente-oneri/show/soggetto/100/anno/2025', $cattura->redirectUrl);
    }

    private function messaggi(): array
    {
        return Session::hasItem('messaggiFlash') ? Session::getItem('messaggiFlash', true) : [];
    }

    private function creaDelega(): DelegaPrecompilata
    {
        $delega = new DelegaPrecompilata($this->dataMapper);
        $delega->id = 6;
        $delega->studio = $this->studioPredefinito;
        $delega->soggetto = $this->contribuente;
        $delega->numero = 'D1';
        $delega->dataConferimento = new SismaDate('2026-01-15');
        $delega->tipoFirma = TipoFirmaDelega::digitale;
        $delega->impronta = str_repeat('a', 64);
        return $delega;
    }

    private function creaRichiesta(): RichiestaPrecompilata
    {
        $intermediario = new Intermediario($this->dataMapper);
        $intermediario->id = 2;
        $intermediario->studio = $this->studioPredefinito;
        $intermediario->soggetto = $this->creaSoggettoFisico(300, $this->studioPredefinito, 'VRDGPP70A01H501Y', 'VERDI', 'GIUSEPPE');
        $richiesta = new RichiestaPrecompilata($this->dataMapper);
        $richiesta->id = 5;
        $richiesta->studio = $this->studioPredefinito;
        $richiesta->anno = 2025;
        $richiesta->modello = ModelloPrecompilata::modello730;
        $richiesta->tipoRichiedente = TipoRichiedente::intermediario;
        $richiesta->richiedente = $intermediario;
        return $richiesta;
    }
}

<?php

namespace Oneri\Tests;

use Oneri\Application\Entities\DocumentoRichiesto;
use Oneri\Application\Entities\Precompilata;
use Oneri\Application\Entities\RaccoltaDocumenti;
use Oneri\Application\Entities\Spesa;
use Oneri\Application\Entities\VocePrecompilata;
use Oneri\Application\Enumerations\OrigineSpesa;
use Oneri\Application\Enumerations\StatoDocumento;
use Oneri\Application\Forms\SpesaForm;
use Oneri\Application\Services\CaricamentoDocumenti;
use Oneri\Application\Services\IndirizziPosta;
use Oneri\Application\Services\MessaggioRaccolta;
use Oneri\Application\Services\Precompilata\ConfrontoPrecompilata;
use Oneri\Application\Services\Precompilata\ImportazionePrecompilata;
use Oneri\Application\Services\ProposteDocumenti;
use Oneri\Application\Services\ScadenzeModulo;
use Anagrafica\Application\Entities\Recapito;
use Anagrafica\Application\Enumerations\TipoRecapito;
use SismaFramework\Orm\CustomTypes\SismaDate;
use Telonio\Application\Enumerations\TipoCasellaPosta;
use Telonio\Application\Enumerations\ModuloSuite;
use Telonio\Tests\TestResultSet;

class ServiziTest extends OneriTestCase
{

    private function raccolta(int $anno, ?string $termine = null): RaccoltaDocumenti
    {
        $raccolta = new RaccoltaDocumenti($this->dataMapper);
        $raccolta->id = $anno;
        $raccolta->studio = $this->studioPredefinito;
        $raccolta->soggetto = $this->contribuente;
        $raccolta->anno = $anno;
        $raccolta->termineConsegna = $termine === null ? null : new SismaDate($termine);
        return $raccolta;
    }

    private function documento(RaccoltaDocumenti $raccolta, string $descrizione, $tipo = null, StatoDocumento $stato = StatoDocumento::daRichiedere): DocumentoRichiesto
    {
        $documento = new DocumentoRichiesto($this->dataMapper);
        $documento->raccoltaDocumenti = $raccolta;
        $documento->descrizione = $descrizione;
        $documento->tipoSpesa = $tipo;
        $documento->stato = $stato;
        return $documento;
    }

    public function testProposteDallAnnoPrecedenteSenzaDuplicati(): void
    {
        $sanitarie = $this->creaTipo(1, 'RP001002');
        $mutuo = $this->creaTipo(2, 'RP007002', 7);
        $corrente = $this->raccolta(2025);
        $precedente = $this->raccolta(2024);
        $giaPresente = $this->documento($corrente, 'Tipo 1', $sanitarie);
        $spesePrecedenti = [$this->creaSpesa($sanitarie, 100.0), $this->creaSpesa($mutuo, 900.0)];
        $documentiPrecedenti = [$this->documento($precedente, 'Certificazione unica')];
        $this->testAdapter->impostaSelectCallback(function (string $query, array $bind) use ($corrente, $precedente, $giaPresente, $spesePrecedenti, $documentiPrecedenti): TestResultSet {
            return match (true) {
                str_contains($query, 'FROM `raccolta_documenti`') => new TestResultSet(in_array(2024, $bind, true) ? [$precedente] : [$corrente]),
                str_contains($query, 'FROM `spesa`') => new TestResultSet($spesePrecedenti),
                str_contains($query, 'FROM `documento_richiesto`') => new TestResultSet(in_array(2024, $bind, true) ? $documentiPrecedenti : [$giaPresente]),
                default => new TestResultSet([]),
            };
        });

        $aggiunti = (new ProposteDocumenti($this->dataMapper))->proponiDallAnnoPrecedente($this->contribuente, 2025);
        $this->assertSame(2, $aggiunti);
    }

    public function testCaricamentoDocumentiCreaSpeseDaCompletare(): void
    {
        $sanitarie = $this->creaTipo(1, 'RP001002');
        $file = [['contenuto' => '%PDF-1.4 scontrino', 'nomeFile' => 'scontrino_farmacia 18-11.pdf', 'tipoMime' => 'application/pdf'], ['contenuto' => 'jpeg', 'nomeFile' => 'ricevuta.jpg', 'tipoMime' => 'image/jpeg']];

        $spese = (new CaricamentoDocumenti($this->dataMapper))->carica($this->contribuente, 2026, $sanitarie, null, $file);

        $this->assertCount(2, $spese);
        $this->assertTrue($spese[0]->daCompletare);
        $this->assertSame(0.0, $spese[0]->importo);
        $this->assertSame(2026, $spese[0]->anno);
        $this->assertSame('scontrino farmacia 18-11', $spese[0]->descrizione);
        $this->assertSame('scontrino_farmacia 18-11.pdf', $spese[0]->nomeFileAllegato);
        $this->assertSame('%PDF-1.4 scontrino', $spese[0]->fileAllegato->getContenutoBinario());
        $this->assertSame('image/jpeg', $spese[1]->tipoMimeAllegato);
        $this->assertSame('.pdf', CaricamentoDocumenti::descrizioneDalNomeFile('.pdf'));
    }

    public function testRichiestaDeiDocumentiAlCliente(): void
    {
        $sanitarie = $this->creaTipo(1, 'RP001002');
        $raccolta = $this->raccolta(2025, '2026-04-30');
        $raccolta->note = 'Ci porti anche il nuovo contratto di affitto.';
        $daRichiedere = $this->documento($raccolta, 'Spese sanitarie con la prova del pagamento', $sanitarie);
        $richiesto = $this->documento($raccolta, 'Certificazione Unica 2026', null, StatoDocumento::richiesto);
        $consegnato = $this->documento($raccolta, 'Interessi del mutuo', null, StatoDocumento::consegnato);
        $this->testAdapter->impostaSelectCallback(fn(string $query) => match (true) {
                    str_contains($query, 'FROM `documento_richiesto`') => new TestResultSet([$daRichiedere, $richiesto, $consegnato]),
                    default => new TestResultSet([]),
                });
        $proposte = new ProposteDocumenti($this->dataMapper);
        $aperti = $proposte->getDocumentiAperti($raccolta);

        $this->assertSame([$daRichiedere, $richiesto], $aperti);
        $this->assertSame('Documenti da consegnare per la dichiarazione 2026 - ' . $this->contribuente->nominativo, MessaggioRaccolta::getOggetto($raccolta));
        $testo = MessaggioRaccolta::getTesto($raccolta, $aperti, 'Studio Demo');
        $this->assertStringStartsWith('Gentile Mario Rossi,', $testo);
        $this->assertStringContainsString("dichiarazione dei redditi 2026 (anno d'imposta 2025) le chiediamo di consegnarci entro il 30/04/2026, se presenti,", $testo);
        $this->assertStringContainsString("- Spese sanitarie con la prova del pagamento\n- Certificazione Unica 2026\n\nCi porti anche il nuovo contratto di affitto.", $testo);
        $this->assertStringEndsWith("Studio Demo\n", $testo);

        $this->assertSame(1, $proposte->segnaRichiesti($raccolta));
        $this->assertSame(StatoDocumento::richiesto, $daRichiedere->stato);
        $this->assertSame(StatoDocumento::consegnato, $consegnato->stato);
        $this->assertSame((new SismaDate())->format('Y-m-d'), $raccolta->dataRichiesta->format('Y-m-d'));
        $this->assertSame([], $proposte->getDocumentiAperti(new RaccoltaDocumenti($this->dataMapper)));
    }

    public function testIndirizziDiPostaDelCliente(): void
    {
        $recapiti = [];
        foreach ([[TipoRecapito::email, 'mario@example.com', false], [TipoRecapito::pec, 'altra@pec.it', false], [TipoRecapito::pec, 'mario.rossi@pec.it', true], [TipoRecapito::telefono, '061234567', true], [TipoRecapito::email, 'mario@example.com', true]] as $indice => [$tipo, $valore, $principale]) {
            $recapito = new Recapito($this->dataMapper);
            $recapito->id = $indice + 1;
            $recapito->soggetto = $this->contribuente;
            $recapito->tipoRecapito = $tipo;
            $recapito->valore = $valore;
            $recapito->principale = $principale;
            $recapiti[] = $recapito;
        }
        $this->testAdapter->impostaSelectCallback(fn(string $query) => str_contains($query, 'recapito') ? new TestResultSet($recapiti) : new TestResultSet([]));

        $indirizzi = (new IndirizziPosta($this->dataMapper))->getIndirizzi($this->contribuente);

        $this->assertSame(['E' => ['mario@example.com'], 'P' => ['mario.rossi@pec.it', 'altra@pec.it']], [TipoCasellaPosta::email->value => $indirizzi[TipoCasellaPosta::email->value], TipoCasellaPosta::pec->value => $indirizzi[TipoCasellaPosta::pec->value]]);
        $this->assertSame(TipoCasellaPosta::pec, IndirizziPosta::getCasellaProposta([TipoCasellaPosta::pec, TipoCasellaPosta::email], $indirizzi));
        $this->assertSame(TipoCasellaPosta::email, IndirizziPosta::getCasellaProposta([TipoCasellaPosta::email], ['E' => [], 'P' => []]));
        $this->assertNull(IndirizziPosta::getCasellaProposta([], $indirizzi));
    }

    public function testSpesaRegistrataSegnaConsegnatoIlDocumento(): void
    {
        $sanitarie = $this->creaTipo(1, 'RP001002');
        $raccolta = $this->raccolta(2025);
        $libero = $this->documento($raccolta, 'Certificazione unica');
        $sanitario = $this->documento($raccolta, 'Spese sanitarie', $sanitarie);
        $this->testAdapter->impostaSelectCallback(fn(string $query) => match (true) {
                    str_contains($query, 'FROM `raccolta_documenti`') => new TestResultSet([$raccolta]),
                    str_contains($query, 'FROM `documento_richiesto`') => new TestResultSet([$libero, $sanitario]),
                    default => new TestResultSet([]),
                });

        $this->assertTrue((new ProposteDocumenti($this->dataMapper))->segnaConsegnato($this->creaSpesa($sanitarie, 50.0)));
        $this->assertSame(StatoDocumento::consegnato, $sanitario->stato);
        $this->assertSame(StatoDocumento::daRichiedere, $libero->stato);
        $this->assertSame(['totale' => 2, 'consegnati' => 1, 'aperti' => 1], ProposteDocumenti::conteggio([$libero, $sanitario]));
    }

    public function testScadenzaDellaRaccoltaNelloScadenzario(): void
    {
        $raccolta = $this->raccolta(2025, '2026-05-15');
        $senzaTermine = $this->raccolta(2024);
        $consegnato = $this->documento($raccolta, 'Spese sanitarie', null, StatoDocumento::consegnato);
        $this->testAdapter->impostaSelectCallback(fn(string $query) => match (true) {
                    str_contains($query, 'FROM `raccolta_documenti`') => new TestResultSet([$raccolta, $senzaTermine]),
                    str_contains($query, 'FROM `documento_richiesto`') => new TestResultSet([$consegnato]),
                    default => new TestResultSet([]),
                });
        $fonte = new ScadenzeModulo($this->dataMapper);

        $scadenze = $fonte->getScadenze($this->studioPredefinito, new SismaDate('2026-05-01'), new SismaDate('2026-05-31'));
        $this->assertCount(1, $scadenze);
        $this->assertSame(ModuloSuite::oneri, $scadenze[0]->modulo);
        $this->assertSame('documenti-2025', $scadenze[0]->riferimento);
        $this->assertTrue($scadenze[0]->completata);
        $this->assertSame('1 di 1 documenti consegnati', $scadenze[0]->dettaglio);

        $this->assertSame([], $fonte->getScadenze($this->studioPredefinito, new SismaDate('2026-06-01'), new SismaDate('2026-06-30'), $this->contribuente));
    }

    public function testImportazioneDellaPrecompilata(): void
    {
        $tipi = [
            'RP001002' => $this->creaTipo(1, 'RP001002'),
            'RP027002' => $this->creaTipo(2, 'RP027002'),
            'RP007002' => $this->creaTipo(3, 'RP007002', 7),
            'RP008002' => $this->creaTipo(4, 'RP008002', 12),
        ];
        $salvate = [];
        $this->testAdapter->impostaSelectCallback(function (string $query, array $bind) use ($tipi): TestResultSet {
            if (str_contains($query, 'FROM `soggetto`')) {
                return new TestResultSet(in_array('RSSMRA80A01H501U', $bind, true) ? [$this->contribuente] : []);
            }
            if (str_contains($query, 'FROM `tipo_spesa`')) {
                return new TestResultSet(array_values($tipi));
            }
            return new TestResultSet([]);
        });

        $esiti = (new ImportazionePrecompilata($this->dataMapper))->importa($this->studioPredefinito, (string) file_get_contents(__DIR__ . '/Fixtures/precompilata-p73.xml'), 'fornitura.xml');
        $this->assertCount(2, $esiti);
        $this->assertTrue($esiti[0]['importata']);
        $this->assertSame(2025, $esiti[0]['precompilata']->anno);
        $this->assertCount(2, $esiti[0]['avvisi']);
        $this->assertFalse($esiti[1]['importata']);
        $this->assertStringContainsString('anagrafica', $esiti[1]['messaggio']);
    }

    public function testConfrontoEIntegrazione(): void
    {
        $sanitarie = $this->creaTipo(1, 'RP001002');
        $assicurazioni = $this->creaTipo(2, 'RP008002', 36);
        $precompilata = new Precompilata($this->dataMapper);
        $precompilata->id = 1;
        $precompilata->studio = $this->studioPredefinito;
        $precompilata->soggetto = $this->contribuente;
        $precompilata->anno = 2025;
        $voci = [$this->voce($precompilata, $sanitarie, 500.0), $this->voce($precompilata, $assicurazioni, 100.0)];
        $spese = [$this->creaSpesa($sanitarie, 350.0), $this->creaSpesa($assicurazioni, 180.0)];
        $this->testAdapter->impostaSelectCallback(fn(string $query) => match (true) {
                    str_contains($query, 'FROM `voce_precompilata`') => new TestResultSet($voci),
                    str_contains($query, 'FROM `spesa`') => new TestResultSet($spese),
                    default => new TestResultSet([]),
                });
        $confronto = new ConfrontoPrecompilata($this->dataMapper);

        $righe = $confronto->getRighe($precompilata);
        $this->assertSame([150.0, -80.0], array_column($righe, 'differenza'));

        $this->assertSame(1, $confronto->integra($precompilata));
        $inserimento = array_last(array_filter($this->testAdapter->queryEseguite, fn(array $query) => str_contains($query['cmd'], 'INSERT INTO `spesa`')));
        $this->assertContains(150.0, $inserimento['bindValues']);
        $this->assertContains(OrigineSpesa::precompilata->value, $inserimento['bindValues']);
        $this->assertContains(ConfrontoPrecompilata::DESCRIZIONE_INTEGRAZIONE, $inserimento['bindValues']);
        $this->assertSame(0, $confronto->integra($precompilata, $assicurazioni));
    }

    public function testControlliDelFormSpesa(): void
    {
        $sanitarie = $this->creaTipo(1, 'RP001002');
        $assegno = $this->creaTipo(2, 'RP022002', null, false);
        $this->testAdapter->impostaSelectCallback(fn(string $query, array $bind) => new TestResultSet(str_contains($query, 'FROM `tipo_spesa`') ? [in_array(2, $bind, true) ? $assegno : $sanitarie] : []));

        $form = $this->formSpesa(['tipoSpesa' => '1', 'importo' => '1.250,40', 'percentuale' => '50', 'metodoPagamento' => 'T', 'dataPagamento' => '2025-02-01']);
        $this->assertTrue($form->isValid());
        $this->assertSame(625.2, $form->resolveEntity()->getImportoACarico());

        $fuoriAnno = $this->formSpesa(['tipoSpesa' => '1', 'importo' => '10', 'percentuale' => '100', 'metodoPagamento' => 'T', 'dataPagamento' => '2024-12-31']);
        $this->assertFalse($fuoriAnno->isValid());
        $this->assertNotEmpty($fuoriAnno->getFilterErrors()->dataPagamentoCustomMessage);

        $senzaCodiceFiscale = $this->formSpesa(['tipoSpesa' => '2', 'importo' => '3000', 'percentuale' => '100', 'metodoPagamento' => 'T', 'riepilogativa' => '1']);
        $this->assertFalse($senzaCodiceFiscale->isValid());
        $this->assertNotEmpty($senzaCodiceFiscale->getFilterErrors()->codiceFiscaleFornitoreCustomMessage);
    }

    private function formSpesa(array $input): SpesaForm
    {
        $spesa = new Spesa($this->dataMapper);
        $spesa->studio = $this->studioPredefinito;
        $spesa->soggetto = $this->contribuente;
        $spesa->anno = 2025;
        $form = (new SpesaForm($spesa))->impostaFamiliari([]);
        $form->handleRequest($this->creaRequest($input));
        return $form;
    }

    private function voce(Precompilata $precompilata, $tipo, float $importo): VocePrecompilata
    {
        $voce = new VocePrecompilata($this->dataMapper);
        $voce->precompilata = $precompilata;
        $voce->tipoSpesa = $tipo;
        $voce->importo = $importo;
        return $voce;
    }
}

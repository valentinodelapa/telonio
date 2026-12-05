<?php

namespace Dichiarativi\Tests;

use Anagrafica\Application\Entities\Soggetto;
use Anagrafica\Application\Enumerations\TipoSoggetto;
use Dichiarativi\Application\Entities\Dichiarazione;
use Dichiarativi\Application\Enumerations\ModelloDichiarativo;
use Dichiarativi\Application\Services\Modello730\Controlli730;
use Dichiarativi\Application\Services\Modello730\DatiRettificati730;
use Dichiarativi\Application\Services\Modello730\Liquidazione730;
use Dichiarativi\Application\Services\QuadriDichiarazione;
use Dichiarativi\Application\Services\Telematico\Generatore730;
use Telonio\Tests\TestResultSet;

/**
 * Modello 730 integrativo, rettificativo e comunicazione dei dati
 * rettificati (circolare per la liquidazione del mod. 730/2026, cap. 21 e
 * 23, par. 19.26.19 e 19.43.2): conguaglio per imposta con il 730-3
 * originario, crediti rimborsati e usati (righi F9 e F10), acconti
 * originari, ammissibilità, dati variati.
 */
class Integrativo730Test extends DichiarativiTestCase
{

    private function creaSoggetto(): Soggetto
    {
        $soggetto = new Soggetto($this->dataMapper);
        $soggetto->id = 200;
        $soggetto->studio = $this->studioPredefinito;
        $soggetto->tipoSoggetto = TipoSoggetto::personaFisica;
        $soggetto->codiceFiscale = 'RSSMRA80A01H501U';
        return $soggetto;
    }

    private function quadri730(Dichiarazione $dichiarazione, array $valori = []): QuadriDichiarazione
    {
        $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper, $this->getCatalogo(ModelloDichiarativo::modello730, 2026));
        foreach ($valori as $codice => $valore) {
            $quadri->imposta($codice, $valore);
        }
        return $quadri;
    }

    private function crea730(?Dichiarazione $originale = null, ?int $codiceIntegrativo = null): Dichiarazione
    {
        $dichiarazione = $this->creaDichiarazione();
        $dichiarazione->soggetto = $this->creaSoggetto();
        $dichiarazione->modello = ModelloDichiarativo::modello730;
        $dichiarazione->dichiarazioneOriginale = $originale;
        $dichiarazione->codiceIntegrativo = $codiceIntegrativo;
        return $dichiarazione;
    }

    public function testIntegrativoConICreditiRimborsatiEUsati(): void
    {
        // 730 originario: IRPEF a credito 500 (200 in compensazione, 300 rimborsati), addizionale comunale trattenuta 40, acconti 360 e 540
        $originale = $this->quadri730($this->crea730(), ['PL091003' => 500, 'PL091004' => 200, 'PL091005' => 300, 'PL093007' => 40,
            'PL094007' => 360, 'PL095007' => 540]);
        // integrativo con nuovi oneri: IRPEF a credito 800, rigo I1 200, rimborsati 300 (F9) e 150 già usati con l'F24 (F10)
        $dichiarazione = $this->crea730($this->crea730(), 1);
        $pf = $this->creaDichiarazione();
        $pf->soggetto = $dichiarazione->soggetto;
        $pf->modello = ModelloDichiarativo::redditiPf;
        $redditi = new QuadriDichiarazione($pf, $this->dataMapper, $this->getCatalogo(ModelloDichiarativo::redditiPf, 2026));
        $redditi->proponi('RN034001', -800);
        $quadri = $this->quadri730($dichiarazione, ['QI001001' => 200, 'QF009001' => 300, 'QF010001' => 150]);
        $this->testAdapter->impostaSelectCallback(fn() => new TestResultSet([]));
        (new Liquidazione730($this->dataMapper))->proponi($dichiarazione, $redditi, $quadri, $originale);
        $q = fn(string $codice) => $quadri->get($codice, 1);
        // compensazione 200 meno 150 già usati: 50 in più fino al credito che resta (800 - 300 - 150); colonna 4 = 150 + 50
        $this->assertSame(['800', '200', '600', '200'], [$q('PL091003'), $q('PL091004'), $q('PL091005'), $q('PL501004')]);
        // acconti 2026 dal 730-3 originario (il rigo differenza dell'integrativo è a credito)
        $this->assertSame(['360', '540'], [$q('PL094007'), $q('PL095007')]);
        // rimborsi: IRPEF 600 - 300 già rimborsati; addizionale comunale trattenuta 40 ora non dovuta
        $risultato = Liquidazione730::getRisultatoIntegrativo($quadri, $originale);
        $this->assertSame([300, 0], $risultato['righi'][171]);
        $this->assertSame([40, 0], $risultato['righi'][173]);
        $this->assertSame([340, 0, 0, []], [$risultato['rimborsato'], $risultato['rimborsoAgenzia'], $risultato['nonRimborsabile'], $risultato['nonAmmesse']]);
        $riepilogo = Liquidazione730::getRiepilogo($quadri, null, false, $risultato);
        $this->assertSame(340, $riepilogo['730 integrativo: rimborsato in busta paga (rigo 178)']);
        $this->assertArrayNotHasKey('rimborsato in busta paga (rigo 163)', $riepilogo);
    }

    public function testConguaglioPerImposta(): void
    {
        $conguaglio = function (array $originario, array $integrativo): ?int {
            $risultato = Liquidazione730::getIntegrativo($this->quadri730($this->crea730(), $integrativo), $this->quadri730($this->crea730(), $originario));
            return in_array('IRPEF', $risultato['nonAmmesse'], true) ? null : $risultato['rimborsi'][171];
        };
        // debito trattenuto: si restituisce il debito in meno; un debito maggiore non è ammesso
        $this->assertSame(200, $conguaglio(['PL091007' => 600], ['PL091007' => 400]));
        $this->assertNull($conguaglio(['PL091007' => 600], ['PL091007' => 700]));
        // debito trattenuto e ora credito: tutto il debito più il credito da rimborsare
        $this->assertSame(700, $conguaglio(['PL091007' => 600], ['PL091003' => 100, 'PL091005' => 100]));
        $this->assertSame(600, $conguaglio(['PL091007' => 600], ['PL091002' => 10]));
        // fino a 12 euro nell'originario: non ammesso un debito oltre 12 euro, rimborsato il credito oltre 12 euro
        $this->assertNull($conguaglio(['PL091006' => 10], ['PL091007' => 50]));
        $this->assertSame(0, $conguaglio(['PL091002' => 10], ['PL091006' => 5]));
        $this->assertSame(100, $conguaglio([], ['PL091003' => 100, 'PL091005' => 100]));
        // credito oltre 12 euro: non ammesso un credito minore o un debito
        $this->assertSame(150, $conguaglio(['PL091003' => 300, 'PL091005' => 300], ['PL091003' => 450, 'PL091005' => 450]));
        $this->assertNull($conguaglio(['PL091003' => 300, 'PL091005' => 300], ['PL091003' => 200, 'PL091005' => 200]));
        $this->assertNull($conguaglio(['PL091003' => 300, 'PL091005' => 300], ['PL091002' => 10]));
        // imposte sostitutive: debito maggiore non ammesso (par. 21.2.2)
        $risultato = Liquidazione730::getIntegrativo($this->quadri730($this->crea730(), ['PL304004' => 120]), $this->quadri730($this->crea730(), ['PL304004' => 100]));
        $this->assertSame(['imposta sostitutiva IVIE'], $risultato['nonAmmesse']);
    }

    public function testSenzaSostitutoFinoA12EuroInCompensazione(): void
    {
        // addizionale regionale versata con l'F24 20, ora 13: 7 euro non rimborsabili, in compensazione con l'F24 (par. 18.9.2)
        $originale = $this->quadri730($this->crea730(), ['PL092007' => 20]);
        $quadri = $this->quadri730($this->crea730(), ['PL092007' => 13]);
        $risultato = Liquidazione730::getRisultatoIntegrativo($quadri, $originale, null, null, true);
        $this->assertSame([0, 0, 7], [$risultato['rimborsato'], $risultato['rimborsoAgenzia'], $risultato['nonRimborsabile']]);
        Liquidazione730::proponiIntegrativoSenzaSostituto($quadri, $originale, null, null, true);
        $this->assertSame(['7', '7'], [$quadri->get('PL502005', 1), $quadri->get('PL545005', 1)]);
        // oltre 12 euro lo rimborsa l'Agenzia (rigo 179)
        $risultato = Liquidazione730::getRisultatoIntegrativo($this->quadri730($this->crea730()), $originale, null, null, true);
        $this->assertSame(20, $risultato['rimborsoAgenzia']);
    }

    public function testRighiF9EF10SoloNellIntegrativo(): void
    {
        $dichiarazione = $this->crea730();
        $quadri = $this->quadri730($dichiarazione, ['QF009001' => 100]);
        $errori = (new Controlli730($this->dataMapper))->getErrori($dichiarazione, $quadri);
        $this->assertContains('F9 e F10: si compilano solo nel 730 integrativo con il codice 1 nella casella "730 integrativo".', $errori);
        // la versione senza il 730 originario
        $dichiarazione->codiceRettificativo = 1;
        $errori = (new Controlli730($this->dataMapper))->getErrori($dichiarazione, $this->quadri730($dichiarazione));
        $this->assertContains('Frontespizio: manca il 730 originario del 730 integrativo, rettificativo o della comunicazione dei dati rettificati.', $errori);
    }

    public function testPercentualeDiPossessoDelQuadroB(): void
    {
        // rigo B1: la percentuale di possesso è la colonna 4 (la colonna 5 è il codice del canone)
        $dichiarazione = $this->crea730();
        $quadri = $this->quadri730($dichiarazione, ['QB001001' => 880, 'QB001002' => 1, 'QB001003' => 365, 'QB001004' => 100]);
        $errori = (new Controlli730($this->dataMapper))->getErrori($dichiarazione, $quadri);
        $this->assertSame([], array_values(array_filter($errori, fn(string $errore) => str_starts_with($errore, 'B1'))));
        $senza = $this->quadri730($dichiarazione, ['QB001001' => 880, 'QB001002' => 1, 'QB001003' => 365, 'QB001005' => 3]);
        $this->assertContains('B1: manca la colonna 4 (percentuale di possesso).', (new Controlli730($this->dataMapper))->getErrori($dichiarazione, $senza));
    }

    public function testSoggettoCheprestaLAssistenzaFiscale(): void
    {
        $dichiarazione = $this->crea730();
        $professionista = $this->creaSoggetto();
        $professionista->codiceFiscale = 'MRNLGU70A01F205X';
        $dichiarazione->vistoProfessionista = $professionista;
        $this->assertSame(3, Generatore730::getAssistenza($dichiarazione)['tipologia']);
        // associazione professionale con il professionista che firma il 730-3 (tipologia 4)
        $associazione = new Soggetto($this->dataMapper);
        $associazione->codiceFiscale = '09667700141';
        $dichiarazione->associazioneProfessionale = $associazione;
        $assistenza = Generatore730::getAssistenza($dichiarazione);
        $this->assertSame([4, $associazione, $professionista], [$assistenza['tipologia'], $assistenza['soggetto'], $assistenza['firmatario']]);
        // CAF con il responsabile dell'assistenza fiscale (tipologia 2), numero di albo obbligatorio
        $caf = new Soggetto($this->dataMapper);
        $caf->codiceFiscale = '09778800152';
        $dichiarazione->associazioneProfessionale = null;
        $dichiarazione->vistoProfessionista = null;
        $dichiarazione->vistoCaf = $caf;
        $dichiarazione->vistoResponsabileCaf = $professionista;
        $this->assertSame(2, Generatore730::getAssistenza($dichiarazione)['tipologia']);
        $errori = (new Controlli730($this->dataMapper))->getErrori($dichiarazione, $this->quadri730($dichiarazione));
        $this->assertContains('Frontespizio: manca il numero di iscrizione all\'albo del CAF (fino a 5 cifre).', $errori);
        $dichiarazione->numeroAlboCaf = '123';
        $dichiarazione->sedePerifericaCaf = '00000';
        $errori = (new Controlli730($this->dataMapper))->getErrori($dichiarazione, $this->quadri730($dichiarazione));
        $this->assertNotContains('Frontespizio: manca il numero di iscrizione all\'albo del CAF (fino a 5 cifre).', $errori);
        $this->assertContains('Frontespizio: il progressivo della sede periferica del CAF è numerico, fino a 5 cifre e diverso da zero.', $errori);
    }

    public function testDatiRettificati(): void
    {
        $originale = $this->quadri730($this->crea730(), ['QE008001' => 12, 'QE008002' => 300, 'QC014005' => 1]);
        $quadri = $this->quadri730($this->crea730(), ['QE008001' => 12, 'QE008002' => 200, 'FA002001' => 'F']);
        $rettifiche = DatiRettificati730::getRettifiche($quadri, $originale);
        $this->assertSame([
            ['quadro' => 'CD', 'rigo' => 14, 'colonna' => 5, 'modulo' => 1, 'rimosso' => true],
            ['quadro' => 'ED', 'rigo' => 8, 'colonna' => 2, 'modulo' => 1, 'rimosso' => false],
            ['quadro' => 'PD', 'rigo' => 2, 'colonna' => 1, 'modulo' => 1, 'rimosso' => false],
        ], $rettifiche);
        $this->assertSame('EC', DatiRettificati730::getRettifiche($quadri, $originale, true)[1]['quadro']);
    }

    public function testCodiceFornituraENomeFile(): void
    {
        $dichiarazione = $this->crea730($this->crea730());
        $dichiarazione->anno = 2025;
        $dichiarazione->comunicazioneRettificati = true;
        $this->assertSame('73C26', Generatore730::getCodiceFornitura($dichiarazione));
        $this->assertSame('73C26_RSSMRA80A01H501U_2025.xml', Generatore730::getNomeFile($dichiarazione));
        $dichiarazione->comunicazioneRettificati = false;
        $dichiarazione->codiceIntegrativo = 1;
        $this->assertSame('73026_RSSMRA80A01H501U_2025_INTEGRATIVO.xml', Generatore730::getNomeFile($dichiarazione));
        $this->assertSame('730 integrativo 2026 (anno 2025)', $dichiarazione->getDescrizione());
    }
}

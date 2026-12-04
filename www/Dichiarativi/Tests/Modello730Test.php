<?php

namespace Dichiarativi\Tests;

use Dichiarativi\Application\Enumerations\ModelloDichiarativo;
use Dichiarativi\Application\Services\TabelleRiferimento\LettoreSpecifiche730;
use Dichiarativi\Application\Services\TabelleRiferimento\SchemaXsd;
use Dichiarativi\Application\Services\TabelleRiferimento\TabelleDichiarativi;
use PHPUnit\Framework\TestCase;

/**
 * Modello 730/2026: catalogo dei campi dallo schema XSD ufficiale e dalla
 * corrispondenza con i righi del modello (sorgente mappa-730-2026.csv).
 */
class Modello730Test extends TestCase
{

    private function leggiMappa(): array
    {
        $file = fopen(TabelleDichiarativi::CARTELLA . 'mappa-730-2026.csv', 'r');
        $intestazione = fgetcsv($file, separator: ';', escape: '');
        $mappa = [];
        while (($riga = fgetcsv($file, separator: ';', escape: '')) !== false) {
            $mappa[] = array_combine($intestazione, $riga);
        }
        fclose($file);
        return $mappa;
    }

    public function testCodiciDeiRighi(): void
    {
        $this->assertSame('QC014005', LettoreSpecifiche730::codice('C14', '5'));
        $this->assertSame('QE04108A', LettoreSpecifiche730::codice('E41', '08A'));
        $this->assertSame('FA002A07', LettoreSpecifiche730::codice('FA2', 'A07'));
        // seconda occorrenza sullo stesso rigo (spese per l'arredo, rigo E57 colonne 3 e 4)
        $this->assertSame('QE057003', LettoreSpecifiche730::codice('E57', '1', 2));
        $this->assertSame('QT101004', LettoreSpecifiche730::codice('T101', '4'));
    }

    public function testCatalogoDalloSchemaEDallaMappa(): void
    {
        $lettore = new LettoreSpecifiche730();
        $campi = $lettore->leggi(new SchemaXsd(TabelleDichiarativi::CARTELLA . 'xsd-730-2026'), $this->leggiMappa());
        // tutti i dati dei quadri dello schema hanno un rigo e una colonna del modello
        $this->assertSame([], $lettore->getNonMappati());
        $this->assertGreaterThan(900, count($campi));
        // sezione V del quadro C (riduzione della pressione fiscale), solo nel primo modulo
        $this->assertSame('DatiContabili/QuadroC/PrimoModulo/RiduzionePressioneFiscale/RedditiArt49', $campi['QC014006']['percorso']);
        $this->assertSame('', $campi['QC014006']['percorsoModuli']);
        $this->assertSame('NP', $campi['QC014006']['formato']);
        $this->assertSame('N3', $campi['QC005001']['formato']);
        // righi ripetuti: occorrenza del gruppo nello schema, anche nei moduli successivi
        $this->assertSame('DatiContabili/QuadroC/PrimoModulo/LavoroDipendente[2]/Reddito', $campi['QC002003']['percorso']);
        $this->assertSame('DatiContabili/QuadroC/Modulo[]/LavoroDipendente[2]/Reddito', $campi['QC002003']['percorsoModuli']);
        // quadri senza PrimoModulo: stesso elemento Modulo per tutti i moduli
        $this->assertSame('DatiContabili/QuadroB/Modulo[]/FabbricatoOrd[5]/Rendita', $campi['QB005001']['percorso']);
        $this->assertSame($campi['QB005001']['percorso'], $campi['QB005001']['percorsoModuli']);
        // colonne per nome, in ordine diverso dallo schema (rigo F3 senza le colonne 3 e 4; rigo M1)
        $this->assertStringEndsWith('Eccedenze/CedolareSecca', $campi['QF003005']['percorso']);
        $this->assertStringEndsWith('IndennitaAnticipazioni/RedditoTotale', $campi['QM001004']['percorso']);
        // stesso rigo con percorsi diversi nel primo modulo e nei successivi
        $this->assertSame('DatiContabili/QuadroF/PrimoModulo/AccontiAltriDati/ImportiSostituto/Importo', $campi['QF011002']['percorso']);
        $this->assertSame('DatiContabili/QuadroF/Modulo[]/ImportiSostituto/Importo', $campi['QF011002']['percorsoModuli']);
        // quadro senza moduli
        $this->assertSame('DatiContabili/QuadroI/UtilizzoF24/Casella', $campi['QI001002']['percorso']);
        $this->assertSame('', $campi['QI001002']['percorsoModuli']);
        $this->assertSame('CF', $campi['FA001005']['formato']);
    }

    public function testSorgentiAllineate(): void
    {
        // le sorgenti del catalogo sono quelle prodotte dal lettore
        $campi = (new LettoreSpecifiche730())->leggi(new SchemaXsd(TabelleDichiarativi::CARTELLA . 'xsd-730-2026'), $this->leggiMappa());
        $righe = file(TabelleDichiarativi::CARTELLA . 'xml-730-2026.csv', FILE_IGNORE_NEW_LINES);
        $this->assertCount(count($campi) + 1, $righe);
        $this->assertSame(ModelloDichiarativo::modello730, ModelloDichiarativo::tryFrom('730'));
        $this->assertSame('73026', ModelloDichiarativo::modello730->getCodiceFornitura(2025));
        $this->assertSame('2026-09-30', ModelloDichiarativo::modello730->getScadenza(2025)->format('Y-m-d'));
        // sigle dei quadri come nel modello: C per i codici QC, FA per i familiari; negli altri modelli invariate
        $this->assertSame(['C', 'FA', 'QC'], [ModelloDichiarativo::modello730->getSiglaQuadro('QC'), ModelloDichiarativo::modello730->getSiglaQuadro('FA'), ModelloDichiarativo::redditiPf->getSiglaQuadro('QC')]);
    }
}

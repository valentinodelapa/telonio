<?php

namespace Dichiarativi\Tests;

use Dichiarativi\Application\Enumerations\CinquePerMille;
use Dichiarativi\Application\Enumerations\ModelloDichiarativo;
use Dichiarativi\Application\Enumerations\OttoPerMille;
use Dichiarativi\Application\Services\QuadriDichiarazione;
use Dichiarativi\Application\Services\TabelleRiferimento\LettoreSpecifiche730;
use Dichiarativi\Application\Services\TabelleRiferimento\SchemaXsd;
use Dichiarativi\Application\Services\TabelleRiferimento\TabelleDichiarativi;
use Dichiarativi\Application\Services\Telematico\Generatore730;
use Dichiarativi\Application\Services\Telematico\ScritturaXml;

/**
 * File telematico del modello 730/2026 ("73026"): quadri e prospetto di
 * liquidazione nei percorsi dello schema (primo modulo e moduli
 * successivi), scelte dell'otto, cinque e due per mille, documento valido
 * per lo schema XSD ufficiale.
 */
class Generatore730Test extends DichiarativiTestCase
{

    public function testFileValidoPerLoSchema(): void
    {
        $dichiarazione = $this->creaDichiarazione();
        $dichiarazione->modello = ModelloDichiarativo::modello730;
        $dichiarazione->ottoPerMille = OttoPerMille::chiesaCattolica;
        $dichiarazione->cinquePerMille = CinquePerMille::ricercaScientifica;
        $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper, $this->getCatalogo(ModelloDichiarativo::modello730, 2026));
        foreach (['QC001001' => 2, 'QC001002' => 1, 'QC001003' => 30000, 'QC005001' => 365, 'QC009001' => 6000, 'QC014005' => 1, 'QC014006' => 30000, 'QC014008' => 365,
            'QE001002' => 1500, 'QB001001' => 800, 'QB001002' => 1, 'QB001003' => 365, 'QB001004' => '100',
            'PL011001' => 30000, 'PL060001' => -150, 'PL091003' => 150, 'PL091005' => 150, 'PL092001' => '10', 'PL092007' => 40] as $codice => $valore) {
            $quadri->imposta($codice, $valore);
        }
        // altre spese nel secondo modulo (E8 del modulo 2) e un fabbricato nel secondo modulo (B1)
        $quadri->imposta('QE008001', 12, 2);
        $quadri->imposta('QE008002', 300, 2);
        $quadri->imposta('QB001001', 500, 2);
        $quadri->imposta('QB001002', 2, 2);
        $quadri->imposta('QB001003', 365, 2);
        $quadri->imposta('QB001004', '50', 2);
        $metodo = new \ReflectionMethod(Generatore730::class, 'getPercorsi');
        $percorsi = $metodo->invoke(new Generatore730($this->dataMapper), 2026);
        $dati = Generatore730::getDatiContabili($quadri, $percorsi);
        $this->assertSame('30000', $dati['QuadroC']['PrimoModulo']['LavoroDipendente'][0]['Reddito']);
        $this->assertSame('300', $dati['QuadroE']['Modulo'][0]['SpeseDetrazioni']['AltreSpese'][0]['Importo']);
        $this->assertSame('500', $dati['QuadroB']['Modulo'][1]['FabbricatoOrd'][0]['Rendita']);
        $this->assertSame('-150', $dati['ProspettoLiquidazione']['PrimoModulo']['Prospetto']['ImpostaNetta']['Differenza']);
        $scelte = Generatore730::getScelte($dichiarazione);
        $this->assertSame('1', $scelte['Scelta8PerMille']['ChiesaCattolica']);
        $this->assertSame('1', $scelte['Scelta2PerMille']['SceltaNonEffettuata']);

        $schema = new SchemaXsd(TabelleDichiarativi::CARTELLA . 'xsd-730-2026');
        $documento = new \DOMDocument('1.0', 'UTF-8');
        $tm = Generatore730::NAMESPACE_TELEMATICO;
        $messaggio = $documento->appendChild($documento->createElementNS($tm, 'tm:Messaggio'));
        $intestazione = $messaggio->appendChild($documento->createElementNS($tm, 'tm:Intestazione'));
        $intestazione->appendChild($documento->createElementNS($tm, 'tm:CodiceFiscaleFornitore', 'VRDGPP75C12F205K'));
        $contenuto = $messaggio->appendChild($documento->createElementNS($tm, 'tm:Contenuto'));
        $contenuto->setAttribute('CodiceFornitura', '73026');
        (new ScritturaXml($schema, Generatore730::PREFISSI))->scrivi($contenuto, $schema->getElementoGlobale(LettoreSpecifiche730::NAMESPACE_730, 'Fornitura'), [
            'Intestazione' => ['TipoFornitore' => '10'],
            'Documento730' => [[
                '@identificativo' => '00001',
                'DichiarazioneDich' => [
                    'Frontespizio' => [
                        'SoggettoFiscale' => ['CodiceFiscale' => 'RSSMRA80A01H501U'],
                        'DatiAnagrafici' => ['Cognome' => 'ROSSI', 'Nome' => 'MARIO', 'Sesso' => 'M', 'DataNascita' => '01011980', 'ComuneNascita' => 'ROMA', 'ProvinciaNascita' => 'RM'],
                        'DomicilioFiscaleSaldo' => ['Comune' => 'ROMA', 'Provincia' => 'RM', 'CodiceComune' => 'H501'],
                        'Firma' => ['NumeroModelli' => '2', 'FirmaDichiarazione' => '1'],
                    ],
                    'DatiContabili' => $dati,
                    'Scelte' => $scelte,
                ],
                'AltriDati' => ['FlagAssenzaDati730-4' => '1'],
                'Mod730DipendentiSenzaSostituto' => '1',
                'SoggettoAssFiscaleDoc' => ['DataConsegna' => '10062026', 'TipologiaSoggettoAssFisc' => '3',
                    'DatiProfessionistaDoc' => ['CFProfessionista' => 'VRDGPP75C12F205K', 'CognomeProfessionista' => 'VERDI', 'NomeProfessionista' => 'GIUSEPPE',
                        'DatiNascitaProfessionista' => ['Sesso' => 'M', 'DataNascita' => '12031975', 'ComuneNascita' => 'MILANO', 'ProvinciaNascita' => 'MI']]],
            ]],
        ]);
        libxml_use_internal_errors(true);
        $valido = $documento->schemaValidate(TabelleDichiarativi::CARTELLA . 'xsd-730-2026/730/2026/fornitura730_2026_v1.xsd');
        $errori = array_map(fn(\LibXMLError $errore) => trim($errore->message), libxml_get_errors());
        libxml_clear_errors();
        $this->assertTrue($valido, implode("\n", $errori));
    }
}

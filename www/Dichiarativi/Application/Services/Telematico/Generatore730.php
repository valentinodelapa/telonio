<?php

namespace Dichiarativi\Application\Services\Telematico;

use Anagrafica\Application\Entities\Indirizzo;
use Anagrafica\Application\Entities\Soggetto;
use Anagrafica\Application\Enumerations\TipoIndirizzo;
use Anagrafica\Application\Models\IndirizzoModel;
use Deleghe\Application\Services\DatiContribuente;
use Dichiarativi\Application\Entities\Dichiarazione;
use Dichiarativi\Application\Enumerations\CinquePerMille;
use Dichiarativi\Application\Enumerations\ModelloDichiarativo;
use Dichiarativi\Application\Enumerations\OttoPerMille;
use Dichiarativi\Application\Models\DichiarazioneModel;
use Dichiarativi\Application\Services\Frontespizio;
use Dichiarativi\Application\Services\Modello730\DatiRettificati730;
use Dichiarativi\Application\Services\Modello730\Liquidazione730;
use Dichiarativi\Application\Services\Modello730\Proposta730;
use Dichiarativi\Application\Services\QuadriDichiarazione;
use Dichiarativi\Application\Services\Redditi\VersamentiRedditi;
use Dichiarativi\Application\Services\TabelleRiferimento\LettoreSpecifiche730;
use Dichiarativi\Application\Services\TabelleRiferimento\SchemaXsd;
use Dichiarativi\Application\Services\TabelleRiferimento\TabelleDichiarativi;
use SismaFramework\Orm\HelperClasses\DataMapper;

/**
 * Fornitura telematica del modello 730 ("73026", XML; specifiche tecniche
 * del provvedimento del 27 febbraio 2026, allegato A) presentato al
 * professionista abilitato: messaggio con il fornitore, fornitura con un
 * documento per dichiarazione, scritto nell'ordine e nei namespace dello
 * schema XSD ufficiale (sorgenti xsd-730-<anno>, ScritturaXml).
 *
 * Il documento ha la dichiarazione del dichiarante e, nella congiunta,
 * quella del coniuge (ciascuna con frontespizio, quadri e prospetto di
 * liquidazione dai valori della propria dichiarazione 730, con il percorso
 * XML di ogni codice in xml-730-<anno>.csv), gli altri dati (congiunta,
 * assenza del 730-4, senza sostituto), il sostituto che effettua il
 * conguaglio, il soggetto che presta l'assistenza fiscale (il
 * professionista del visto di conformità, il CAF o l'associazione
 * professionale, che è anche il fornitore: circolare per la liquidazione,
 * par. 19.1.2), il 730-4 per il sostituto
 * con gli importi da trattenere e da rimborsare dei righi da 91 a 101 del
 * 730-3 (assente, con la casella, se non ce ne sono: specifiche, par. 4.1)
 * e gli esiti contabili del conguaglio.
 *
 * Il 730 integrativo ha il codice della casella "730 integrativo"; con il
 * codice 1 il 730-4 integrativo e gli esiti contabili hanno gli importi da
 * rimborsare dal confronto con il 730-3 originario (righi da 171 a 179),
 * con i codici 2 e 3 il 730-4 ordinario con la casella "integrativo dati
 * sostituto errati". Il 730 rettificativo ha il codice della casella "730
 * rettificativo" e, con il sostituto, sempre il 730-4 (anche senza importi:
 * specifiche, par. 4.1). La comunicazione dei dati rettificati del CAF o
 * del professionista ("73C26", circolare per la liquidazione, cap. 23) ha
 * la sua casella, i dati variati rispetto al 730 originario e la data di
 * consegna di quello, senza scelte, sostituto, firma e 730-4.
 */
class Generatore730
{

    public const NAMESPACE_TELEMATICO = GeneratoreIrap::NAMESPACE_TELEMATICO;
    public const PREFISSI = [
        self::NAMESPACE_TELEMATICO => 'tm',
        'urn:www.agenziaentrate.gov.it:specificheTecniche:common' => 'cm',
        'urn:www.agenziaentrate.gov.it:specificheTecniche:sco:common' => 'sc',
        LettoreSpecifiche730::NAMESPACE_730 => 'm730',
        'urn:www.agenziaentrate.gov.it:specificheTecniche:sco:sce' => 'sce',
    ];

    /** Elementi della scelta dell'otto per mille per istituzione */
    private const OTTO_PER_MILLE = ['CC' => 'ChiesaCattolica', 'AV' => 'UnioneChieseCristianeAvventiste7giorno', 'AD' => 'AssembleeDiDioInItalia', 'VA' => 'UnioneDelleChieseMetodisteValdesi',
        'LU' => 'ChiesaEvangelicaLuteranaInItalia', 'EB' => 'UnioneComunitaEbraicheItaliane', 'OR' => 'SacraArcidiocesiOrtodossaEsarcato', 'AP' => 'ChiesaApostolicaItalia',
        'BA' => 'UnioneCristianaEvangelicaBattista', 'BU' => 'UnioneBuddhistaItaliana', 'IN' => 'UnioneInduistaItaliana', 'SG' => 'IstitutoBuddistaIbisg', 'CI' => 'ChiesaInghilterraItalia'];

    /** Elementi della scelta del cinque per mille per finalità */
    private const CINQUE_PER_MILLE = ['TS' => 'SostegnoVolontariatoNonLucrative', 'RS' => 'RicercaScientifica', 'RN' => 'RicercaSanitaria', 'BC' => 'BeniCulturaliPaesaggistici',
        'CO' => 'SostegnoSocialeComune', 'SD' => 'SostegnoAssociazioniSportive', 'AP' => 'SostegnoEntiAreeProtette'];

    /** Importi del 730-4: elemento => [rigo del 730-3, colonna] */
    private const TRATTENERE = ['IrpefTrattenere' => [91, 7], 'AddRegTrattenere' => [92, 7], 'AddComTrattenere' => [93, 7], 'IrpefPrimaRataTrattenere' => [94, 7],
        'IrpefSecondaRataTrattenere' => [95, 7], 'TassSepAccontoTrattenere' => [96, 7], 'AddComAccontoTrattenere' => [97, 7], 'PremiRisultatoTrattenere' => [98, 7],
        'CedolareTrattenere' => [99, 7], 'CedolarePrimaRataTrattenere' => [100, 7], 'CedolareSecondaRataTrattenere' => [101, 7]];
    private const RIMBORSARE = ['IrpefRimborsare' => [91, 5], 'AddRegRimborsare' => [92, 5], 'AddComRimborsare' => [93, 5], 'CedolareRimborsare' => [99, 5]];

    public function __construct(private DataMapper $dataMapper = new DataMapper(), private string $cartella = TabelleDichiarativi::CARTELLA)
    {

    }

    public static function getNomeFile(Dichiarazione $dichiarazione): string
    {
        $versione = match (true) {
            $dichiarazione->comunicazioneRettificati => '',
            $dichiarazione->codiceRettificativo !== null => '_RETTIFICATIVO',
            $dichiarazione->codiceIntegrativo !== null => '_INTEGRATIVO',
            default => '',
        };
        return sprintf('%s_%s_%d%s.xml', self::getCodiceFornitura($dichiarazione), preg_replace('/\W+/', '', $dichiarazione->soggetto->codiceFiscale), $dichiarazione->anno, $versione);
    }

    /**
     * Codice della fornitura: "73026", "73C26" per la comunicazione dei dati
     * rettificati.
     */
    public static function getCodiceFornitura(Dichiarazione $dichiarazione): string
    {
        $codice = $dichiarazione->modello->getCodiceFornitura($dichiarazione->anno);
        return $dichiarazione->comunicazioneRettificati ? '73C' . substr($codice, 3) : $codice;
    }

    /**
     * @throws \InvalidArgumentException se mancano dati obbligatori o un valore non ha un posto nello schema
     */
    public function genera(Dichiarazione $dichiarazione, ?QuadriDichiarazione $quadri = null): string
    {
        foreach ((new DichiarazioneModel($this->dataMapper))->getByModello(ModelloDichiarativo::modello730) as $altra) {
            if (isset($dichiarazione->id) && ($altra->dichiarazioneConiuge?->id === $dichiarazione->id)) {
                throw new \InvalidArgumentException('È il 730 del coniuge nella dichiarazione congiunta di ' . $altra->soggetto->nominativo . ': si trasmette con quella del dichiarante.');
            }
        }
        $assistenza = self::getAssistenza($dichiarazione);
        if (($dichiarazione->sostituto === null) && ($dichiarazione->senzaSostituto === false)) {
            throw new \InvalidArgumentException('Indicare nel frontespizio il sostituto d\'imposta che effettua il conguaglio o la casella dei dipendenti senza sostituto.');
        }
        if ($dichiarazione->dataConsegna === null) {
            throw new \InvalidArgumentException('Indicare nel frontespizio la data di consegna del 730.');
        }
        $comunicazione = $dichiarazione->comunicazioneRettificati;
        if (($comunicazione || ($dichiarazione->codiceIntegrativo !== null) || ($dichiarazione->codiceRettificativo !== null)) && ($dichiarazione->dichiarazioneOriginale === null)) {
            throw new \InvalidArgumentException('Indicare nel frontespizio il 730 originario.');
        }
        $quadri ??= new QuadriDichiarazione($dichiarazione, $this->dataMapper);
        $coniuge = $dichiarazione->dichiarazioneConiuge;
        $quadriConiuge = $coniuge === null ? null : new QuadriDichiarazione($coniuge, $this->dataMapper);
        // 730 integrativo con il codice 1: confronto con il 730-3 originario (righi da 171 a 179)
        $proposta = new Proposta730($this->dataMapper);
        $originale = $proposta->getQuadriOriginale($dichiarazione);
        $integrativo = $originale === null ? null
                : Liquidazione730::getRisultatoIntegrativo($quadri, $originale, $quadriConiuge, $coniuge === null ? null : $proposta->getQuadriOriginale($coniuge), $dichiarazione->senzaSostituto);
        $annoModello = $dichiarazione->getAnnoModello();
        $schema = new SchemaXsd($this->cartella . 'xsd-730-' . $annoModello);
        $fornitura = $schema->getElementoGlobale(LettoreSpecifiche730::NAMESPACE_730, 'Fornitura') ?? throw new \RuntimeException('Elemento Fornitura non trovato nello schema 730');
        $percorsi = $this->getPercorsi($annoModello);
        $documento730_4 = $comunicazione ? null : $this->get730_4($dichiarazione, $quadri, $quadriConiuge, $assistenza, $integrativo, $originale);
        $risultato = Liquidazione730::getRisultato($quadri, $quadriConiuge, $dichiarazione->senzaSostituto);
        $quadriPerRettifiche = fn(Dichiarazione $versione) => DatiRettificati730::getRettifiche(new QuadriDichiarazione($versione, $this->dataMapper),
                new QuadriDichiarazione($versione->dichiarazioneOriginale, $this->dataMapper), $versione !== $dichiarazione);
        $valori = [
            'Intestazione' => ['TipoFornitore' => '10'],
            'Documento730' => [[
                '@identificativo' => '00001',
                'DichiarazioneDich' => [
                    'Frontespizio' => $this->getFrontespizio($dichiarazione, $quadri, true),
                    'DatiContabili' => self::getDatiContabili($quadri, $percorsi),
                    'Scelte' => $comunicazione ? null : self::getScelte($dichiarazione),
                ],
                'DichiarazioneCon' => $coniuge === null ? null : [
                    'Frontespizio' => $this->getFrontespizio($coniuge, $quadriConiuge, false),
                    'DatiContabili' => self::getDatiContabili($quadriConiuge, $percorsi),
                    'Scelte' => $comunicazione ? null : self::getScelte($coniuge),
                ],
                'AltriDati' => [
                    'FlagConferma' => $dichiarazione->flagConferma ? '1' : null,
                    // casella di assenza del 730-4 solo con il sostituto: senza sostituto il 730-4 non c'è (circolare, par. 18.6, schema 4)
                    'FlagAssenzaDati730-4' => ($documento730_4 === null) && ($dichiarazione->sostituto !== null) && ($comunicazione === false) ? '1' : null,
                    'Rettificativo' => $dichiarazione->codiceRettificativo === null ? null : (string) $dichiarazione->codiceRettificativo,
                    'Integrativo' => $dichiarazione->codiceIntegrativo === null ? null : (string) $dichiarazione->codiceIntegrativo,
                    'DichiarazioneCongiunta' => $coniuge === null ? null : '1',
                    // lettera "A" nella casella "730 senza sostituto" del frontespizio, con la casella dei dati del sostituto (istruzioni 730/2026)
                    'Mod730SenzaSostituto' => $dichiarazione->senzaSostituto ? 'A' : null,
                    'ComunicazioneDatiRettificati' => $comunicazione ? '1' : null,
                ],
                'Sostituto' => ($dichiarazione->sostituto === null) || $comunicazione ? null : $this->getSostituto($dichiarazione->sostituto, $dichiarazione->anno),
                'Mod730DipendentiSenzaSostituto' => $dichiarazione->senzaSostituto ? '1' : null,
                'SoggettoAssFiscaleDoc' => $this->getAssistenzaDocumento($dichiarazione, $assistenza),
                'Documento_730-4' => $documento730_4,
                'EsitiContabili' => [
                    // 730 integrativo con il codice 1: i righi da 161 a 164 non si compilano (circolare, par. 19.43.1.1)
                    'Conguaglio' => $integrativo !== null ? null : [
                        'NumeroRate' => self::importo((int) Liquidazione730::getNumeroRate($quadri, $risultato)),
                        'ImportoTrattenutoSaldo' => self::importo($risultato['trattenuto']),
                        'ImportoTrattenutoAcconto' => self::importo($risultato['secondaRata']),
                        'ImportoDaVersareF24Saldo' => self::importo($risultato['versareF24']),
                        'ImportoDaVersareF24Acconto' => self::importo($risultato['accontoF24']),
                        'ImportoRimborsato' => self::importo($risultato['rimborsato']),
                        'ImportoRimborsatoAgenzia' => self::importo($risultato['rimborsoAgenzia']),
                    ],
                    'Mod730Integrativo' => ($integrativo === null) || ($integrativo['rimborsato'] + $integrativo['rimborsoAgenzia'] === 0) ? null : [
                        'ImportiRimborsare' => self::getRimborsiIntegrativo($quadri, $quadriConiuge, $originale, $integrativo),
                        'ImportoRimborsato' => self::importo($integrativo['rimborsato']),
                        'ImportoRimborsatoAgenzia' => self::importo($integrativo['rimborsoAgenzia']),
                    ],
                    'VersamentiF24' => $dichiarazione->senzaSostituto && ($integrativo === null) ? self::getVersamentiF24($quadri, $quadriConiuge) : null,
                    // imposte sostitutive da versare con l'F24 o rimborsate (righi 165 e 166 del 730-3)
                    'ConguaglioSostitutive' => self::getSostitutive($quadri, $quadriConiuge),
                ],
                // dati variati della comunicazione dei dati rettificati: fino a 20 per modulo
                'DatiRettificati' => $comunicazione ? self::getDatiRettificati(array_merge($quadriPerRettifiche($dichiarazione),
                        ($coniuge?->dichiarazioneOriginale === null) ? [] : $quadriPerRettifiche($coniuge))) : null,
            ]],
        ];
        $documento = new \DOMDocument('1.0', 'UTF-8');
        $documento->formatOutput = true;
        $tm = self::NAMESPACE_TELEMATICO;
        $messaggio = $documento->createElementNS($tm, 'tm:Messaggio');
        foreach (self::PREFISSI as $namespace => $prefisso) {
            $messaggio->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:' . $prefisso, $namespace);
        }
        $documento->appendChild($messaggio);
        $intestazione = $messaggio->appendChild($documento->createElementNS($tm, 'tm:Intestazione'));
        $intestazione->appendChild($documento->createElementNS($tm, 'tm:CodiceFiscaleFornitore', strtoupper($assistenza['soggetto']->codiceFiscale)));
        $contenuto = $messaggio->appendChild($documento->createElementNS($tm, 'tm:Contenuto'));
        $contenuto->setAttribute('CodiceFornitura', self::getCodiceFornitura($dichiarazione));
        (new ScritturaXml($schema, self::PREFISSI))->scrivi($contenuto, $fornitura, $valori);
        return $documento->saveXML();
    }

    /**
     * Quadri e prospetto di liquidazione: ogni codice nel suo percorso XML;
     * nel primo modulo il percorso del primo modulo, nei successivi quello
     * dei moduli ("Modulo[]" numerato: dal primo per i quadri senza
     * PrimoModulo, dal secondo modulo per gli altri). Gli importi zero non
     * si scrivono.
     *
     * @param array<string, array{0: string, 1: string}> $percorsi
     * @return array<string, mixed>
     */
    public static function getDatiContabili(QuadriDichiarazione $quadri, array $percorsi): array
    {
        $albero = [];
        foreach ($quadri->getValori() as $modulo => $campi) {
            foreach ($campi as $codice => $dati) {
                $valore = GeneratoreIrap::formatta($quadri->getCampo($codice)->formato, $dati['valore']);
                if ($valore === null) {
                    continue;
                }
                [$primo, $successivi] = $percorsi[$codice] ?? throw new \InvalidArgumentException('Campo ' . $codice . ' senza posto nello schema XML del 730: toglierlo dalla dichiarazione.');
                $percorso = $modulo === 1 ? $primo : $successivi;
                if ($percorso === '') {
                    throw new \InvalidArgumentException(sprintf('Campo %s nel modulo %d: il dato c\'è solo nel primo modulo del 730.', $codice, $modulo));
                }
                $numero = str_contains($primo, '/PrimoModulo/') ? $modulo - 1 : $modulo;
                $percorso = str_replace('/Modulo[]/', '/Modulo[' . $numero . ']/', $percorso);
                self::imposta($albero, array_slice(explode('/', $percorso), 1), $valore);
            }
        }
        return $albero;
    }

    /**
     * @param string[] $parti
     */
    private static function imposta(array &$albero, array $parti, string $valore): void
    {
        $parte = array_shift($parti);
        if (preg_match('/^(.+)\[(\d+)\]$/', $parte, $occorrenza) === 1) {
            $nome = $occorrenza[1];
            $indice = (int) $occorrenza[2] - 1;
            $albero[$nome] ??= [];
            for ($i = 0; $i <= $indice; $i++) {
                $albero[$nome][$i] ??= [];
            }
            ksort($albero[$nome]);
            if (count($parti) === 0) {
                $albero[$nome][$indice] = $valore;
                return;
            }
            self::imposta($albero[$nome][$indice], $parti, $valore);
            return;
        }
        if (count($parti) === 0) {
            $albero[$parte] = $valore;
            return;
        }
        $albero[$parte] ??= [];
        self::imposta($albero[$parte], $parti, $valore);
    }

    /**
     * @return array<string, array{0: string, 1: string}> codice => [percorso nel primo modulo, nei successivi]
     */
    private function getPercorsi(int $annoModello): array
    {
        $file = @fopen($this->cartella . 'xml-730-' . $annoModello . '.csv', 'r') ?: throw new \RuntimeException('Percorsi XML del modello 730 ' . $annoModello . ' non trovati: eseguire "sisma specifiche-dichiarativi --modello=730".');
        $percorsi = [];
        fgetcsv($file, separator: ';', escape: '');
        while (($riga = fgetcsv($file, separator: ';', escape: '')) !== false) {
            if (count($riga) >= 3) {
                $percorsi[$riga[0]] = [$riga[1], $riga[2]];
            }
        }
        fclose($file);
        return $percorsi;
    }

    /**
     * @return array<string, mixed>
     */
    private function getFrontespizio(Dichiarazione $dichiarazione, QuadriDichiarazione $quadri, bool $dichiarante): array
    {
        $soggetto = $dichiarazione->soggetto;
        $mancanti = DatiContribuente::getDatiMancanti($soggetto);
        if (count($mancanti) > 0) {
            throw new \InvalidArgumentException(sprintf('%s: mancano nell\'Anagrafica %s.', $soggetto->nominativo, implode(', ', $mancanti)));
        }
        $anno = $dichiarazione->anno;
        $saldo = VersamentiRedditi::getDomicilio($this->dataMapper, $soggetto, new \DateTimeImmutable($anno . '-01-01'))
                ?? throw new \InvalidArgumentException($soggetto->nominativo . ': domicilio fiscale al 1° gennaio ' . $anno . ' non trovato nell\'Anagrafica.');
        $acconto = VersamentiRedditi::getDomicilio($this->dataMapper, $soggetto, new \DateTimeImmutable(($anno + 1) . '-01-01'));
        $recapiti = (new Frontespizio($this->dataMapper))->getRecapiti($soggetto);
        [$comune, $provincia] = DatiContribuente::getLuogoNascita($soggetto);
        $domicilio = fn($comune) => ['Comune' => self::testo($comune->denominazione), 'Provincia' => $comune->siglaProvincia, 'CodiceComune' => $comune->codiceCatastale];
        $frontespizio = [
            'SoggettoFiscale' => ['CodiceFiscale' => strtoupper($soggetto->codiceFiscale), 'Email' => $recapiti['email'] === null ? null : strtoupper($recapiti['email']), 'Telefono' => $recapiti['telefono']],
            'DatiAnagrafici' => ['Cognome' => self::testo($soggetto->cognome), 'Nome' => self::testo($soggetto->nome), 'Sesso' => $soggetto->sesso?->value,
                'DataNascita' => $soggetto->dataNascita?->format('dmY'), 'ComuneNascita' => self::testo($comune), 'ProvinciaNascita' => in_array($provincia, ['EE', ''], true) ? null : $provincia],
            'DomicilioFiscaleSaldo' => $domicilio($saldo),
            'DomicilioFiscaleAcconto' => ($acconto !== null) && ($acconto->codiceCatastale !== $saldo->codiceCatastale) ? $domicilio($acconto) : null,
            // la comunicazione dei dati rettificati non riporta la firma del contribuente (circolare, cap. 23)
            'Firma' => ['NumeroModelli' => (string) max(1, max($quadri->getModuli() ?: [1])), 'FirmaDichiarazione' => $dichiarazione->comunicazioneRettificati ? null : '1'],
        ];
        $rappresentante = $dichiarazione->dichiarante;
        if ($dichiarante && ($rappresentante !== null)) {
            [$comuneR, $provinciaR] = DatiContribuente::getLuogoNascita($rappresentante);
            $frontespizio['Rappresentante'] = [
                'SoggettoFiscale' => ['CodiceFiscale' => strtoupper($rappresentante->codiceFiscale)],
                'DatiAnagrafici' => ['Cognome' => self::testo($rappresentante->cognome), 'Nome' => self::testo($rappresentante->nome), 'Sesso' => $rappresentante->sesso?->value,
                    'DataNascita' => $rappresentante->dataNascita?->format('dmY'), 'ComuneNascita' => self::testo($comuneR), 'ProvinciaNascita' => in_array($provinciaR, ['EE', ''], true) ? null : $provinciaR],
                'Firma' => '1',
            ];
        }
        return $frontespizio;
    }

    /**
     * Scelte dell'otto, del cinque e del due per mille.
     *
     * @return array<string, mixed>
     */
    public static function getScelte(Dichiarazione $dichiarazione): array
    {
        $otto = match (true) {
            $dichiarazione->ottoPerMille === null => ['SceltaNonEffettuata' => '1'],
            $dichiarazione->ottoPerMille === OttoPerMille::stato => ['Stato' => ['Codice' => $dichiarazione->finalitaStato === null ? null : (string) $dichiarazione->finalitaStato, 'Firma' => '1']],
            default => [self::OTTO_PER_MILLE[$dichiarazione->ottoPerMille->value] => '1'],
        };
        $cinque = ['SceltaNonEffetuata' => '1'];
        if ($dichiarazione->cinquePerMille !== null) {
            $elemento = self::CINQUE_PER_MILLE[$dichiarazione->cinquePerMille->value];
            $cinque = [$elemento => $dichiarazione->cinquePerMille === CinquePerMille::comuneResidenza ? ['Firma' => '1']
                : ['Firma' => '1', 'CodiceFiscale' => $dichiarazione->beneficiarioCinquePerMille === '' ? null : $dichiarazione->beneficiarioCinquePerMille]];
        }
        $due = ($dichiarazione->duePerMille ?? '') === '' ? ['SceltaNonEffettuata' => '1'] : ['Codice' => $dichiarazione->duePerMille, 'Firma' => '1'];
        return ['Scelta5PerMille' => $cinque, 'Scelta8PerMille' => $otto, 'Scelta2PerMille' => $due];
    }

    /**
     * Rigo 165 del 730-3: imposte sostitutive a debito con i primi acconti
     * (saldo e primo acconto) e secondi acconti; rigo 166: rimborsi.
     *
     * @return array<string, ?string>
     */
    private static function getSostitutive(QuadriDichiarazione $quadri, ?QuadriDichiarazione $coniuge): array
    {
        $calcola = function (?QuadriDichiarazione $q): array {
            if ($q === null) {
                return [0, 0, 0];
            }
            $c = fn(int $rigo, int $colonna) => $q->haCampo(sprintf('PL%03d%03d', $rigo, $colonna)) ? $q->getImporto(sprintf('PL%03d%03d', $rigo, $colonna), 1) : 0;
            $saldo = 0;
            $rimborso = 0;
            foreach ([301, 304, 307, 310, 311, 312, 313, 314, 315, 316, 317, 320, 321, 322, 323] as $rigo) {
                $saldo += $c($rigo, 4);
                $rimborso += $c($rigo, 8);
            }
            $saldo += $c(302, 4) + $c(305, 4) + $c(308, 4) + $c(318, 4);
            return [$saldo, $c(303, 4) + $c(306, 4) + $c(309, 4) + $c(319, 4), $rimborso];
        };
        [$saldoDic, $accontoDic, $creditoDic] = $calcola($quadri);
        [$saldoCon, $accontoCon, $creditoCon] = $calcola($coniuge);
        return ['ImportoSaldoDic' => self::importo($saldoDic), 'ImportoSaldoCon' => self::importo($saldoCon), 'ImportoAccontoDic' => self::importo($accontoDic),
            'ImportoAccontoCon' => self::importo($accontoCon), 'ImportoCreditoDic' => self::importo($creditoDic), 'ImportoCreditoCon' => self::importo($creditoCon)];
    }

    /**
     * Importi da versare con l'F24 del 730 senza sostituto (righi da 231 a
     * 245 del 730-3), con il codice della regione e del comune dal
     * prospetto.
     *
     * @return array<string, ?string>
     */
    private static function getVersamentiF24(QuadriDichiarazione $quadri, ?QuadriDichiarazione $coniuge = null): array
    {
        $righi = Liquidazione730::getVersamentiSenzaSostituto($quadri, $coniuge)['righi'];
        // codice della regione e del comune del dichiarante o, se il solo debito è del coniuge, del coniuge
        $codice = fn(int $rigo) => $quadri->get(sprintf('PL%03d001', $rigo), 1) ?? $coniuge?->get(sprintf('PL%03d001', $rigo), 1);
        $codiceConiuge = fn(int $rigo) => $coniuge?->get(sprintf('PL%03d001', $rigo), 1);
        return [
            'F24DebitoIrpef' => self::importo($righi[231]),
            'F24DebitoCodRegione' => $righi[232] > 0 ? $codice(92) : null,
            'F24DebitoAddReg' => self::importo($righi[232]),
            'F24DebitoCodComune' => $righi[233] > 0 ? $codice(93) : null,
            'F24DebitoAddCom' => self::importo($righi[233]),
            'F24DebitoPrimaRataAccIrpef' => self::importo($righi[234]),
            'F24DebitoAccontoTassSep' => self::importo($righi[235]),
            'F24DebitoCodComuneAcconto' => $righi[236] > 0 ? $codice(97) : null,
            'F24DebitoAccontoAddCom' => self::importo($righi[236]),
            'F24DebitoImpostaSost' => self::importo($righi[237]),
            'F24DebitoCedolare' => self::importo($righi[238]),
            'F24DebitoPrimaRataAccCedolare' => self::importo($righi[239]),
            'F24DebitoCodRegioneConiuge' => $righi[241] > 0 ? $codiceConiuge(92) : null,
            'F24DebitoAddRegConiuge' => self::importo($righi[241]),
            'F24DebitoCodComuneConiuge' => $righi[242] > 0 ? $codiceConiuge(93) : null,
            'F24DebitoAddComConiuge' => self::importo($righi[242]),
            'F24DebitoCodComuneAccontoConiuge' => $righi[243] > 0 ? $codiceConiuge(97) : null,
            'F24DebitoAccontoAddComConiuge' => self::importo($righi[243]),
            'F24DebitoSecondaRataAccIrpef' => self::importo($righi[244]),
            'F24DebitoSecondaRataAccCedolare' => self::importo($righi[245]),
        ];
    }

    /**
     * Sostituto d'imposta: codice fiscale, cognome e nome o denominazione,
     * sede (domicilio fiscale, sede legale o residenza dell'Anagrafica).
     *
     * @return array<string, mixed>
     */
    private function getSostituto(Soggetto $sostituto, int $anno): array
    {
        $sede = $this->getIndirizzo($sostituto, $anno) ?? throw new \InvalidArgumentException('Sostituto d\'imposta ' . $sostituto->nominativo . ': sede non trovata nell\'Anagrafica.');
        return [
            'CodiceFiscale' => strtoupper($sostituto->codiceFiscale),
            'DatiAnagraficiPF' => $sostituto->isPersonaFisica() ? ['Cognome' => self::testo($sostituto->cognome), 'Nome' => self::testo($sostituto->nome)] : null,
            'DenominazionePNF' => $sostituto->isPersonaFisica() ? null : self::testo($sostituto->nominativo),
            'Residenza' => [
                'Comune' => self::testo($sede->comune?->denominazione), 'Provincia' => $sede->comune?->siglaProvincia, 'CodiceComune' => $sede->comune?->codiceCatastale,
                'Cap' => $sede->cap, 'Indirizzo' => self::testo($sede->indirizzo), 'NumCivico' => self::testo($sede->numeroCivico), 'Frazione' => self::testo($sede->frazione),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    /**
     * Soggetto che presta l'assistenza fiscale (circolare per la
     * liquidazione, par. 19.1.2): tipologia 2 il CAF con il responsabile
     * dell'assistenza fiscale, 4 l'associazione professionale con il
     * professionista che firma il 730-3, 3 il professionista abilitato. Il
     * suo codice fiscale è quello del fornitore.
     *
     * @return array{tipologia: int, soggetto: Soggetto, firmatario: Soggetto}
     * @throws \InvalidArgumentException se mancano i dati
     */
    public static function getAssistenza(Dichiarazione $dichiarazione): array
    {
        if ($dichiarazione->vistoCaf !== null) {
            return ['tipologia' => 2, 'soggetto' => $dichiarazione->vistoCaf, 'firmatario' => $dichiarazione->vistoResponsabileCaf
                ?? throw new \InvalidArgumentException('Indicare nel frontespizio il responsabile dell\'assistenza fiscale del CAF.')];
        }
        $professionista = $dichiarazione->vistoProfessionista
                ?? throw new \InvalidArgumentException('Indicare nel frontespizio chi presta l\'assistenza fiscale: il professionista del visto di conformità (anche di un\'associazione professionale) o il CAF.');
        return $dichiarazione->associazioneProfessionale === null ? ['tipologia' => 3, 'soggetto' => $professionista, 'firmatario' => $professionista]
            : ['tipologia' => 4, 'soggetto' => $dichiarazione->associazioneProfessionale, 'firmatario' => $professionista];
    }

    /**
     * Soggetto che presta l'assistenza nel documento (con la data di
     * consegna): dati del CAF con il responsabile e la sede (casella della
     * sede centrale senza società di servizi e sede periferica), del
     * professionista o dell'associazione con il professionista.
     *
     * @param array{tipologia: int, soggetto: Soggetto, firmatario: Soggetto} $assistenza
     * @return array<string, mixed>
     */
    private function getAssistenzaDocumento(Dichiarazione $dichiarazione, array $assistenza): array
    {
        $firmatario = $assistenza['firmatario'];
        $dati = ['DataConsegna' => $dichiarazione->dataConsegna->format('dmY'), 'TipologiaSoggettoAssFisc' => (string) $assistenza['tipologia']];
        return $dati + match ($assistenza['tipologia']) {
            2 => ['DatiCafDoc' => self::getCaf($dichiarazione) + [
                    'CFResponsabile' => strtoupper($firmatario->codiceFiscale), 'CognomeResponsabile' => self::testo($firmatario->cognome), 'NomeResponsabile' => self::testo($firmatario->nome),
                    'CFSocServizi' => $dichiarazione->societaServiziCaf, 'IdSedePeriferica' => $dichiarazione->sedePerifericaCaf,
                    'CasellaAttestazioneCaf' => ($dichiarazione->societaServiziCaf ?? $dichiarazione->sedePerifericaCaf) === null ? '1' : null]],
            4 => ['DatiAssociazioneDoc' => self::getAssociazione($assistenza) + ['DatiNascitaProfessionista' => $this->getProfessionista($firmatario)['DatiNascitaProfessionista']]],
            default => ['DatiProfessionistaDoc' => $this->getProfessionista($firmatario)],
        };
    }

    /**
     * Soggetto che presta l'assistenza nel 730-4, con il domicilio e
     * l'indirizzo email obbligatorio (recapiti dell'Anagrafica o
     * dell'intermediario).
     *
     * @param array{tipologia: int, soggetto: Soggetto, firmatario: Soggetto} $assistenza
     * @return array<string, mixed>
     */
    private function getAssistenza730_4(Dichiarazione $dichiarazione, array $assistenza): array
    {
        $soggetto = $assistenza['soggetto'];
        $email = (new Frontespizio($this->dataMapper))->getRecapiti($soggetto)['email']
                ?? ($dichiarazione->intermediario?->soggetto->id === $soggetto->id ? $dichiarazione->intermediario->email : null)
                ?? throw new \InvalidArgumentException($soggetto->nominativo . ': manca l\'indirizzo email (recapiti dell\'Anagrafica o intermediario), obbligatorio nel 730-4.');
        $sede = $this->getIndirizzo($soggetto, $dichiarazione->anno + 1)
                ?? throw new \InvalidArgumentException($soggetto->nominativo . ': domicilio non trovato nell\'Anagrafica (serve nel 730-4).');
        $domicilio = ['Comune' => self::testo($sede->comune?->denominazione), 'Provincia' => $sede->comune?->siglaProvincia,
            'CodiceComune' => $sede->comune?->codiceCatastale, 'Cap' => $sede->cap, 'Indirizzo' => self::testo(trim($sede->indirizzo . ' ' . ($sede->numeroCivico ?? ''))),
            'Email' => mb_strtoupper($email)];
        $professionista = $assistenza['firmatario'];
        return match ($assistenza['tipologia']) {
            2 => ['DatiCaf730-4' => self::getCaf($dichiarazione) + ['DomicilioCaf' => $domicilio]],
            4 => ['DatiAssociazione730-4' => self::getAssociazione($assistenza) + ['DomicilioAssociazione' => $domicilio]],
            default => ['DatiProfessionista730-4' => ['CFProfessionista' => strtoupper($professionista->codiceFiscale), 'CognomeProfessionista' => self::testo($professionista->cognome),
                    'NomeProfessionista' => self::testo($professionista->nome), 'DomicilioProf' => $domicilio]],
        };
    }

    /**
     * @return array<string, ?string>
     */
    private static function getCaf(Dichiarazione $dichiarazione): array
    {
        return ['CFCaf' => $dichiarazione->vistoCaf->codiceFiscale, 'DenominazioneCaf' => self::testo($dichiarazione->vistoCaf->nominativo),
            'NumeroAlbo' => $dichiarazione->numeroAlboCaf ?? throw new \InvalidArgumentException('Indicare nel frontespizio il numero di iscrizione all\'albo del CAF.')];
    }

    /**
     * @param array{soggetto: Soggetto, firmatario: Soggetto} $assistenza
     * @return array<string, ?string>
     */
    private static function getAssociazione(array $assistenza): array
    {
        $professionista = $assistenza['firmatario'];
        return ['CFAssociazione' => $assistenza['soggetto']->codiceFiscale, 'DenominazioneAssociazione' => self::testo($assistenza['soggetto']->nominativo),
            'CFProfessionista' => strtoupper($professionista->codiceFiscale), 'CognomeProfessionista' => self::testo($professionista->cognome), 'NomeProfessionista' => self::testo($professionista->nome)];
    }

    private function getProfessionista(Soggetto $professionista): array
    {
        [$comune, $provincia] = DatiContribuente::getLuogoNascita($professionista);
        return [
            'CFProfessionista' => strtoupper($professionista->codiceFiscale),
            'CognomeProfessionista' => self::testo($professionista->cognome),
            'NomeProfessionista' => self::testo($professionista->nome),
            'DatiNascitaProfessionista' => ['Sesso' => $professionista->sesso?->value, 'DataNascita' => $professionista->dataNascita?->format('dmY'),
                'ComuneNascita' => self::testo($comune), 'ProvinciaNascita' => in_array($provincia, ['EE', ''], true) ? null : $provincia],
        ];
    }

    /**
     * Modello 730-4 per il sostituto: importi da trattenere e da rimborsare
     * del dichiarante e del coniuge (righi da 91 a 101 del 730-3); null se
     * non ce ne sono o senza sostituto. Nel 730 integrativo con il codice 1
     * il 730-4 integrativo con gli importi da rimborsare (righi da 171 a
     * 176); nel rettificativo il 730-4 c'è sempre, anche senza importi.
     *
     * @param array{righi: array<int, array{0: int, 1: int}>, rimborsato: int}|null $integrativo
     * @return array<string, mixed>|null
     */
    private function get730_4(Dichiarazione $dichiarazione, QuadriDichiarazione $quadri, ?QuadriDichiarazione $coniuge, array $assistenza, ?array $integrativo = null, ?QuadriDichiarazione $originale = null): ?array
    {
        if ($dichiarazione->sostituto === null) {
            return null;
        }
        $rettificativo = $dichiarazione->codiceRettificativo !== null;
        $rigo = fn(?QuadriDichiarazione $q, int $numero, int $colonna) => $q === null ? 0 : $q->getImporto(sprintf('PL%03d%03d', $numero, $colonna), 1);
        $codice = fn(?QuadriDichiarazione $q, int $numero) => $q?->get(sprintf('PL%03d001', $numero), 1);
        $importi = function (string $elemento, int $numero, int $colonna) use ($quadri, $coniuge, $rigo, $codice): ?array {
            $dich = $rigo($quadri, $numero, $colonna);
            $con = $rigo($coniuge, $numero, $colonna);
            if ($dich + $con === 0) {
                return null;
            }
            $valori = ['ImportoDichiarante' => self::importo($dich), 'ImportoConiuge' => self::importo($con), 'ImportoTotale' => self::importo($dich + $con)];
            return match ($numero) {
                92 => ['ImportoAddizionale' => $valori, 'CodiceRegioneDichiarante' => $dich > 0 ? $codice($quadri, 92) : null, 'CodiceRegioneConiuge' => $con > 0 ? $codice($coniuge, 92) : null],
                93, 97 => ['ImportoAddizionale' => $valori, 'CodiceComuneDichiarante' => $dich > 0 ? $codice($quadri, $numero) : null, 'CodiceComuneConiuge' => $con > 0 ? $codice($coniuge, $numero) : null],
                default => $valori,
            };
        };
        $trattenere = [];
        foreach (self::TRATTENERE as $elemento => [$numero, $colonna]) {
            $trattenere[$elemento] = $importi($elemento, $numero, $colonna);
        }
        $rimborsare = [];
        foreach (self::RIMBORSARE as $elemento => [$numero, $colonna]) {
            $rimborsare[$elemento] = $importi($elemento, $numero, $colonna);
        }
        $importi = $integrativo === null ? count(array_filter($trattenere)) + count(array_filter($rimborsare)) : $integrativo['rimborsato'];
        if (($importi === 0) && ($rettificativo === false)) {
            return null;
        }
        $contabili = match (true) {
            $importi === 0 => null,
            $integrativo !== null => ['Integrativo_730-4' => ['ImportiRimborsare' => self::getRimborsiIntegrativo($quadri, $coniuge, $originale, $integrativo)]],
            default => null,
        };
        $soggetto = $dichiarazione->soggetto;
        [$comune, $provincia] = DatiContribuente::getLuogoNascita($soggetto);
        $risultato = Liquidazione730::getRisultato($quadri, $coniuge);
        return [
            'DatiAnagraficiDichiarante' => ['Cognome' => self::testo($soggetto->cognome), 'Nome' => self::testo($soggetto->nome), 'Sesso' => $soggetto->sesso?->value,
                'DataNascita' => $soggetto->dataNascita?->format('dmY'), 'ComuneNascita' => self::testo($comune), 'ProvinciaNascita' => in_array($provincia, ['EE', ''], true) ? null : $provincia,
                'CFDichiarante' => strtoupper($soggetto->codiceFiscale)],
            'Sostituto' => $this->getSostituto($dichiarazione->sostituto, $dichiarazione->anno),
            'SoggettoAssFiscale730-4' => $this->getAssistenza730_4($dichiarazione, $assistenza),
            // caselle "rettificativo" e "integrativo" con il codice del frontespizio (anche 1 nel 730-4 integrativo: lo chiede la procedura di controllo)
            'AltriDati' => ['Rettificativo' => $rettificativo ? (string) $dichiarazione->codiceRettificativo : null,
                'Integrativo' => $dichiarazione->codiceIntegrativo === null ? null : (string) $dichiarazione->codiceIntegrativo],
            // conguaglio di luglio (agosto e settembre per i pensionati): saldo e primi acconti meno i rimborsi, nella congiunta per i due coniugi
            'DatiContabili730-4' => ($importi === 0) || ($contabili !== null) ? $contabili : ['Ordinario_730-4' => ['ImportiTrattenere' => $trattenere, 'ImportiRimborsare' => $rimborsare,
                'Conguaglio' => ['NumeroRate' => self::importo((int) Liquidazione730::getNumeroRate($quadri, $risultato)), 'ImportoRimborsare' => self::importo($risultato['rimborsato']), 'ImportoTrattenere' => self::importo($risultato['trattenuto'])]]],
        ];
    }

    /**
     * Importi da rimborsare del 730 integrativo per imposta (righi da 171 a
     * 176: dichiarante, coniuge e totale), con il codice della regione e del
     * comune del domicilio fiscale dal 730-3 (o dal 730-3 originario).
     *
     * @param array{righi: array<int, array{0: int, 1: int}>} $integrativo
     * @return array<string, mixed>
     */
    private static function getRimborsiIntegrativo(QuadriDichiarazione $quadri, ?QuadriDichiarazione $coniuge, ?QuadriDichiarazione $originale, array $integrativo): array
    {
        $codice = fn(?QuadriDichiarazione $q, int $rigo) => $q?->get(sprintf('PL%03d001', $rigo), 1);
        $importi = function (int $rigo) use ($integrativo): ?array {
            [$dic, $con] = $integrativo['righi'][$rigo];
            return $dic + $con === 0 ? null : ['ImportoDichiarante' => self::importo($dic), 'ImportoConiuge' => self::importo($con), 'ImportoTotale' => self::importo($dic + $con)];
        };
        $addizionale = function (int $rigo, string $tipo) use ($integrativo, $importi, $codice, $quadri, $coniuge, $originale): ?array {
            $valori = $importi($rigo);
            if ($valori === null) {
                return null;
            }
            $imposta = Liquidazione730::RIGHI_INTEGRATIVO[$rigo][0];
            [$dic, $con] = $integrativo['righi'][$rigo];
            return ['ImportoAddizionale' => $valori,
                'Codice' . $tipo . 'Dichiarante' => $dic > 0 ? ($codice($quadri, $imposta) ?? $codice($originale, $imposta)) : null,
                'Codice' . $tipo . 'Coniuge' => $con > 0 ? $codice($coniuge, $imposta) : null];
        };
        return ['IrpefRimborsare' => $importi(171), 'AddRegRimborsare' => $addizionale(172, 'Regione'), 'AddComRimborsare' => $addizionale(173, 'Comune'),
            'CedolareRimborsare' => $importi(176), 'TassazioneSepRimborsare' => $importi(174), 'PremiRisultatoRimborsare' => $importi(175)];
    }

    /**
     * Dati variati della comunicazione dei dati rettificati, venti per
     * modulo.
     *
     * @param list<array{quadro: string, rigo: int, colonna: int, modulo: int, rimosso: bool}> $rettifiche
     * @return array<string, mixed>
     */
    private static function getDatiRettificati(array $rettifiche): array
    {
        $moduli = [];
        foreach (array_chunk($rettifiche, 20) as $gruppo) {
            $moduli[] = ['Rettifica' => array_map(fn(array $rettifica) => ['Quadro' => $rettifica['quadro'], 'Rigo' => (string) $rettifica['rigo'],
                'Colonna' => $rettifica['colonna'] === 0 ? null : (string) $rettifica['colonna'], 'Modulo' => (string) $rettifica['modulo'],
                'DatoRimosso' => $rettifica['rimosso'] ? '1' : null], $gruppo)];
        }
        return ['Modulo' => $moduli];
    }

    /**
     * Sede del sostituto o domicilio del professionista: domicilio fiscale,
     * sede legale, sede operativa (lo studio del professionista), residenza.
     */
    public function getIndirizzo(Soggetto $soggetto, int $anno): ?Indirizzo
    {
        $indirizzi = (new IndirizzoModel($this->dataMapper))->getVigentiAl($soggetto, new \DateTimeImmutable($anno . '-12-31'));
        foreach ([TipoIndirizzo::domicilioFiscale, TipoIndirizzo::sedeLegale, TipoIndirizzo::sedeOperativa, TipoIndirizzo::residenza] as $tipo) {
            foreach ($indirizzi as $indirizzo) {
                if (($indirizzo->tipoIndirizzo === $tipo) && ($indirizzo->comune !== null)) {
                    return $indirizzo;
                }
            }
        }
        return null;
    }

    private static function importo(int $importo): ?string
    {
        return $importo === 0 ? null : (string) $importo;
    }

    private static function testo(?string $testo): ?string
    {
        return ($testo === null) || (trim($testo) === '') ? null : mb_strtoupper(trim($testo));
    }
}

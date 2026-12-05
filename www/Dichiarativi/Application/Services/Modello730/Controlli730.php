<?php

namespace Dichiarativi\Application\Services\Modello730;

use Dichiarativi\Application\Entities\Dichiarazione;
use Dichiarativi\Application\Services\Iva\ControlliIva;
use Dichiarativi\Application\Services\QuadriDichiarazione;
use SismaFramework\Orm\HelperClasses\DataMapper;

/**
 * Controlli del modello 730: errori che impediscono la presentazione,
 * segnalazioni da confermare, avvertenze.
 */
class Controlli730
{

    /** Righi del 730 con le colonne obbligatorie quando il rigo è compilato */
    private const OBBLIGATORI = [
        'QA' => ['righi' => 6, 'colonne' => [2 => 'titolo', 4 => 'giorni di possesso', 5 => 'percentuale di possesso']],
        'QB' => ['righi' => 5, 'colonne' => [2 => 'utilizzo', 3 => 'giorni di possesso', 4 => 'percentuale di possesso']],
    ];

    public function __construct(private DataMapper $dataMapper = new DataMapper())
    {

    }

    /**
     * @return string[]
     */
    public function getErrori(Dichiarazione $dichiarazione, QuadriDichiarazione $quadri): array
    {
        $errori = $this->getErroriVersione($dichiarazione, $quadri);
        if ($dichiarazione->soggetto->isPersonaFisica() === false) {
            $errori[] = 'Il modello 730 è solo per le persone fisiche.';
        }
        // frontespizio (circolare per la liquidazione, par. 19.1.2; specifiche tecniche, par. 3.4)
        // soggetto che presta l'assistenza fiscale (circolare per la liquidazione, par. 19.1.2): professionista, CAF o associazione professionale
        if (($dichiarazione->vistoProfessionista === null) && ($dichiarazione->vistoCaf === null)) {
            $errori[] = 'Frontespizio: manca chi presta l\'assistenza fiscale e trasmette il 730 (professionista del visto di conformità, anche di un\'associazione professionale, o CAF).';
        }
        if ($dichiarazione->vistoCaf !== null) {
            if (preg_match('/^\d{1,5}$/', (string) $dichiarazione->numeroAlboCaf) !== 1) {
                $errori[] = 'Frontespizio: manca il numero di iscrizione all\'albo del CAF (fino a 5 cifre).';
            }
            if (($dichiarazione->societaServiziCaf !== null) && (preg_match('/^\d{11}$/', $dichiarazione->societaServiziCaf) !== 1)) {
                $errori[] = 'Frontespizio: il codice fiscale della società di servizi del CAF è numerico di 11 cifre.';
            }
            if (($dichiarazione->sedePerifericaCaf !== null) && (preg_match('/^(?!0+$)\d{1,5}$/', $dichiarazione->sedePerifericaCaf) !== 1)) {
                $errori[] = 'Frontespizio: il progressivo della sede periferica del CAF è numerico, fino a 5 cifre e diverso da zero.';
            }
            if ($dichiarazione->associazioneProfessionale !== null) {
                $errori[] = 'Frontespizio: l\'assistenza fiscale la presta il CAF o l\'associazione professionale, non entrambi.';
            }
        }
        if (($dichiarazione->associazioneProfessionale !== null) && (preg_match('/^\d{11}$/', $dichiarazione->associazioneProfessionale->codiceFiscale) !== 1)) {
            $errori[] = 'Frontespizio: il codice fiscale dell\'associazione professionale è numerico di 11 cifre.';
        }
        // nella congiunta il sostituto (o la casella dei dipendenti senza sostituto) è nel 730 del dichiarante
        $coniuge = ($dichiarazione->dichiarazioneConiuge === null) && ((new Proposta730($this->dataMapper))->getAltraDichiarazione($dichiarazione) !== null);
        if (($dichiarazione->sostituto === null) && ($dichiarazione->senzaSostituto === false) && ($coniuge === false)) {
            $errori[] = 'Frontespizio: manca il sostituto d\'imposta che effettua il conguaglio (o la casella dei dipendenti senza sostituto).';
        }
        if ($dichiarazione->dataConsegna === null) {
            $errori[] = 'Frontespizio: manca la data di consegna del 730.';
        }
        // rigo C14, colonna 1 (codice del punto 390 della CU) obbligatorio con i redditi di lavoro dipendente dei tipi 2, 3, 4, 8 e 9
        $dipendente = false;
        foreach ($quadri->getModuli() as $modulo) {
            for ($rigo = 1; $rigo <= 3; $rigo++) {
                $dipendente = $dipendente || in_array($quadri->getImporto(sprintf('QC%03d001', $rigo), $modulo), [2, 3, 4, 8, 9], true);
            }
        }
        if ($dipendente && ($quadri->get('QC014001', 1) === null)) {
            $errori[] = 'C14: manca il codice del trattamento integrativo (colonna 1, punto 390 della Certificazione Unica), obbligatorio con i redditi di lavoro dipendente.';
        }
        $rate = $quadri->get('QF006007', 1);
        if (($rate !== null) && (((int) $rate < 2) || ((int) $rate > 7))) {
            $errori[] = 'F6: il numero delle rate del saldo e del primo acconto (colonna 7) va da 2 a 7.';
        }
        foreach ($quadri->getModuli() as $modulo) {
            $etichetta = $modulo > 1 ? 'Mod. ' . $modulo . ', ' : '';
            foreach (self::OBBLIGATORI as $quadro => ['righi' => $righi, 'colonne' => $colonne]) {
                for ($rigo = 1; $rigo <= $righi; $rigo++) {
                    $codice = fn(int $colonna) => sprintf('%s%03d%03d', $quadro, $rigo, $colonna);
                    if ($quadri->get($codice(1), $modulo) === null) {
                        continue;
                    }
                    foreach ($colonne as $colonna => $nome) {
                        if ($quadri->get($codice($colonna), $modulo) === null) {
                            $errori[] = sprintf('%s%s%d: manca la colonna %d (%s).', $etichetta, substr($quadro, 1), $rigo, $colonna, $nome);
                        }
                    }
                }
            }
        }
        return $errori;
    }

    /**
     * 730 integrativo, rettificativo e comunicazione dei dati rettificati
     * (circolare per la liquidazione, cap. 21 e 23; istruzioni 730, parte II,
     * cap. 5): il 730 originario; righi F9 e F10 solo nell'integrativo con il
     * codice 1, uguali al 730-3 originario (crediti rimborsati, colonna 5) e
     * non oltre i crediti in compensazione (colonna 4); integrativo ammesso
     * solo senza un minor credito o un maggior debito; rettificativo con un
     * altro sostituto: senza sostituto; comunicazione con almeno un dato
     * variato.
     *
     * @return string[]
     */
    private function getErroriVersione(Dichiarazione $dichiarazione, QuadriDichiarazione $quadri): array
    {
        $errori = [];
        $originale = $dichiarazione->dichiarazioneOriginale;
        $versione = ($dichiarazione->codiceIntegrativo !== null) || ($dichiarazione->codiceRettificativo !== null) || $dichiarazione->comunicazioneRettificati;
        if ($versione && ($originale === null)) {
            $errori[] = 'Frontespizio: manca il 730 originario del 730 integrativo, rettificativo o della comunicazione dei dati rettificati.';
        }
        $integrativo = $dichiarazione->isIntegrativoImposte() ? $dichiarazione->getOriginaleIntegrativo() : null;
        $compilati = array_filter(range(1, 6), fn(int $colonna) => ((string) $quadri->get(sprintf('QF009%03d', $colonna), 1) . (string) $quadri->get(sprintf('QF010%03d', $colonna), 1)) !== '');
        if (($integrativo === null) && (count($compilati) > 0)) {
            $errori[] = 'F9 e F10: si compilano solo nel 730 integrativo con il codice 1 nella casella "730 integrativo".';
        }
        if ($integrativo !== null) {
            $quadriOriginale = new QuadriDichiarazione($integrativo, $this->dataMapper);
            foreach ([1 => 91, 2 => 92, 3 => 93, 4 => 99] as $colonna => $rigo) {
                $rimborsato = $quadriOriginale->getImporto(sprintf('PL%03d005', $rigo), 1);
                if ($quadri->getImporto(sprintf('QF009%03d', $colonna), 1) !== $rimborsato) {
                    $errori[] = sprintf('F9, colonna %d: deve essere il credito rimborsato con il 730 originario (rigo %d, colonna 5 del 730-3 originario: %d euro).', $colonna, $rigo, $rimborsato);
                }
                $compensabile = $quadriOriginale->getImporto(sprintf('PL%03d004', $rigo), 1);
                if ($quadri->getImporto(sprintf('QF010%03d', $colonna), 1) > $compensabile) {
                    $errori[] = sprintf('F10, colonna %d: il credito usato con l\'F24 non può superare quello in compensazione del 730 originario (rigo %d, colonna 4 del 730-3 originario: %d euro).', $colonna, $rigo, $compensabile);
                }
            }
            $proposta = new Proposta730($this->dataMapper);
            $altra = $proposta->getAltraDichiarazione($dichiarazione);
            $quadriAltra = $altra === null ? null : new QuadriDichiarazione($altra, $this->dataMapper);
            $originaleAltra = $altra === null ? null : $proposta->getQuadriOriginale($altra);
            $coniuge = ($altra !== null) && ($dichiarazione->dichiarazioneConiuge === null);
            $nonAmmesse = $coniuge && ($originaleAltra !== null)
                    ? Liquidazione730::getRisultatoIntegrativo($quadriAltra, $originaleAltra, $quadri, $quadriOriginale)['nonAmmesse']
                    : Liquidazione730::getRisultatoIntegrativo($quadri, $quadriOriginale, $quadriAltra, $originaleAltra)['nonAmmesse'];
            if (count($nonAmmesse) > 0) {
                $errori[] = '730 integrativo non ammesso: rispetto al 730 originario risulta un minor credito o un maggior debito di ' . implode(', ', $nonAmmesse) . '; l\'integrazione va presentata con il modello Redditi PF.';
            }
        }
        if (($dichiarazione->codiceIntegrativo !== null) && ($dichiarazione->comunicazioneRettificati)) {
            $errori[] = 'Frontespizio: la comunicazione dei dati rettificati non è un 730 integrativo.';
        }
        // rettificativo con un sostituto diverso da quello del 730 originario: come 730 senza sostituto e senza 730-4 (circolare, par. 21.5.3)
        if (($dichiarazione->codiceRettificativo !== null) && ($originale !== null) && ($dichiarazione->sostituto !== null)
                && ($dichiarazione->sostituto->id !== $originale->sostituto?->id)) {
            $errori[] = 'Frontespizio: il 730 rettificativo con un sostituto d\'imposta diverso da quello del 730 originario si presenta come 730 senza sostituto (circolare per la liquidazione, par. 21.5.3.3).';
        }
        if (($dichiarazione->codiceRettificativo !== null) && $dichiarazione->senzaSostituto && ($dichiarazione->codiceIntegrativo !== null)) {
            $errori[] = 'Frontespizio: il 730 rettificativo senza sostituto non può essere anche integrativo (circolare per la liquidazione, par. 21.5.3.1).';
        }
        if ($dichiarazione->comunicazioneRettificati && ($originale !== null)) {
            $altra = (new Proposta730($this->dataMapper))->getAltraDichiarazione($dichiarazione);
            $rettifiche = DatiRettificati730::getRettifiche($quadri, new QuadriDichiarazione($originale, $this->dataMapper));
            if (($altra !== null) && ($altra->dichiarazioneOriginale !== null)) {
                array_push($rettifiche, ...DatiRettificati730::getRettifiche(new QuadriDichiarazione($altra, $this->dataMapper), new QuadriDichiarazione($altra->dichiarazioneOriginale, $this->dataMapper), true));
            }
            if (count($rettifiche) === 0) {
                $errori[] = 'Comunicazione dei dati rettificati: nessun dato è diverso da quello del 730 originario.';
            }
        }
        return $errori;
    }

    /** Righi (con le colonne, vuoto per tutte) riportati nel file ma non considerati nel calcolo del 730-3 */
    private const NON_CALCOLATI = [
        'QF003' => ['013', '014'],
        'QF004' => [],
        'QF005' => [],
        'QF007' => [],
        'QF010' => ['005', '006'],
        'QF015' => [],
        'QT105' => [],
    ];

    /**
     * Righi compilati che il calcolo non considera (eccedenze dei premi di
     * risultato e delle dichiarazioni integrative ultrannuali, ritenute e
     * acconti sospesi, soglia di esenzione dell'addizionale comunale, crediti
     * delle imposte sostitutive usati con l'F24 prima del 730 integrativo, importo esente del socio IAP, minusvalenze della
     * sezione V del quadro T): restano nel file, il 730-3 va verificato.
     *
     * @return string[]
     */
    public function getSegnalazioni(QuadriDichiarazione $quadri): array
    {
        $segnalazioni = [];
        foreach (self::NON_CALCOLATI as $rigo => $colonne) {
            foreach ($quadri->getModuli() ?: [1] as $modulo) {
                foreach ($quadri->getValori()[$modulo] ?? [] as $codice => $dati) {
                    if (str_starts_with($codice, $rigo) && ((count($colonne) === 0) || in_array(substr($codice, 5), $colonne, true)) && ($dati['valore'] !== null)) {
                        $segnalazioni[$rigo] = sprintf('Rigo %s compilato: non è considerato nel calcolo del prospetto di liquidazione, verificare il 730-3.', substr($rigo, 1, 1) . (int) substr($rigo, 2));
                    }
                }
            }
        }
        return array_values($segnalazioni);
    }

    /**
     * @return string[]
     */
    public function getAvvertenze(QuadriDichiarazione $quadri, ?Dichiarazione $dichiarazione = null): array
    {
        $avvertenze = array_values(array_filter([ControlliIva::getAvvisoVisto($dichiarazione)]));
        // termini: integrativo entro il 25 ottobre (26 ottobre 2026, il 25 è domenica), rettificativo con lo stesso sostituto entro il 10 novembre
        $annoPresentazione = $dichiarazione === null ? null : $dichiarazione->anno + 1;
        $oggi = new \DateTimeImmutable('today');
        if (($dichiarazione?->codiceIntegrativo !== null) && ($oggi > new \DateTimeImmutable($annoPresentazione . '-10-26'))) {
            $avvertenze[] = 'Il 730 integrativo si presenta entro il 25 ottobre (26 ottobre se il 25 è festivo): dopo, l\'integrazione va fatta con il modello Redditi PF.';
        }
        if (($dichiarazione?->codiceRettificativo !== null) && ($dichiarazione->sostituto !== null) && ($oggi > new \DateTimeImmutable($annoPresentazione . '-11-10'))) {
            $avvertenze[] = 'Il 730 rettificativo inviato dopo il 10 novembre si presenta come 730 senza sostituto (circolare per la liquidazione, par. 21.5.3.1).';
        }
        if (($dichiarazione?->codiceIntegrativo === 2) && ($dichiarazione->dichiarazioneOriginale !== null) && ($dichiarazione->sostituto?->id === $dichiarazione->dichiarazioneOriginale->sostituto?->id)) {
            $avvertenze[] = 'Il 730 integrativo con il codice 2 corregge i dati del sostituto d\'imposta, che sono uguali a quelli del 730 originario.';
        }
        foreach (explode("\n", (string) $dichiarazione?->avvisi) as $avviso) {
            if (str_contains($avviso, 'il 730 non accoglie')) {
                $avvertenze[] = $avviso;
            }
        }
        return $avvertenze;
    }
}

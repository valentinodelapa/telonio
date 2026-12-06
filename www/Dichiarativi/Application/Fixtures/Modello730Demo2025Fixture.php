<?php

namespace Dichiarativi\Application\Fixtures;

use Anagrafica\Application\Entities\ContrattoLocazione;
use Anagrafica\Application\Entities\DatiCatastali;
use Anagrafica\Application\Entities\Immobile;
use Anagrafica\Application\Entities\Indirizzo;
use Anagrafica\Application\Entities\InterventoEdilizio;
use Anagrafica\Application\Entities\Possesso;
use Anagrafica\Application\Entities\Recapito;
use Anagrafica\Application\Enumerations\NaturaGiuridica;
use Anagrafica\Application\Enumerations\PeriodicitaIva;
use Anagrafica\Application\Enumerations\TipoRecapito;
use Anagrafica\Application\Entities\Soggetto;
use Anagrafica\Application\Enumerations\CategoriaCatastale;
use Anagrafica\Application\Enumerations\CausaleClassamento;
use Anagrafica\Application\Enumerations\RuoloLegame;
use Anagrafica\Application\Enumerations\Sesso;
use Anagrafica\Application\Enumerations\TipoCatasto;
use Anagrafica\Application\Enumerations\TipoContrattoLocazione;
use Anagrafica\Application\Enumerations\TipoDetrazioneEdilizia;
use Anagrafica\Application\Enumerations\TipoIndirizzo;
use Anagrafica\Application\Enumerations\TitoloPossesso;
use Anagrafica\Application\Enumerations\UtilizzoImmobile;
use Anagrafica\Application\Fixtures\SoggettoAlfaFixture;
use Anagrafica\Application\Models\ComuneModel;
use Anagrafica\Application\Models\NazioneModel;
use Contabilita\Application\Enumerations\ImpegnoPresentazione;
use Dichiarativi\Application\Entities\AttivitaEstera;
use Dichiarativi\Application\Entities\CertificazioneAutonomo;
use Dichiarativi\Application\Entities\CertificazioneUnica;
use Dichiarativi\Application\Entities\CessioneFinanziaria;
use Dichiarativi\Application\Entities\Dichiarazione;
use Dichiarativi\Application\Entities\ValoreCertificazioneUnica;
use Dichiarativi\Application\Enumerations\CinquePerMille;
use Dichiarativi\Application\Enumerations\CodiceInvestimentoEstero;
use Dichiarativi\Application\Enumerations\ModelloDichiarativo;
use Dichiarativi\Application\Enumerations\OttoPerMille;
use Dichiarativi\Application\Enumerations\StatoDichiarazione;
use Dichiarativi\Application\HelperClasses\AziendaDemo;
use Dichiarativi\Application\Services\Frontespizio;
use Dichiarativi\Application\Services\Modello730\Proposta730;
use Dichiarativi\Application\Services\Modello730\Versioni730;
use Dichiarativi\Application\Services\QuadriDichiarazione;
use Dichiarativi\Application\Services\Redditi\PuntiCertificazioneUnica as Punti;
use SismaFramework\Core\BaseClasses\BaseFixture;
use SismaFramework\Orm\CustomTypes\SismaDate;
use Telonio\Application\Entities\Studio;
use Telonio\Application\Fixtures\StudioFixture;
use Telonio\Application\HelperClasses\CodiceFiscale;

/**
 * Modelli 730/2026 demo (anno 2025) presentati al dott. Marini, che presta
 * l'assistenza fiscale e trasmette con il visto di conformità:
 *
 * - Luca Marino, due rapporti a tempo determinato consecutivi con due
 *   Certificazioni Uniche (trattamento integrativo non spettante, somma
 *   che non concorre al reddito erogata da entrambi i sostituti: rigo C14
 *   con 8.773 euro di redditi, 265 giorni e 493 euro di somma), senza un
 *   sostituto per il conguaglio a fine anno: il risultato si versa con
 *   l'F24 o lo rimborsa l'Agenzia (righi 162 e 164 del 730-3);
 * - Marco Ferrara, dipendente di Alfa Consulting (sostituto che effettua il
 *   conguaglio), e la moglie Giulia Rizzo, pensionata, con la
 *   dichiarazione congiunta: spese sanitarie di Marco inserite a mano nel
 *   rigo E1, ritenute sulla pensione superiori all'imposta di Giulia; il
 *   credito dell'una riduce il debito dell'altro in busta paga;
 * - Elena Bruno, dipendente di Alfa Consulting, con gli altri quadri: metà
 *   di un terreno (quadro A), abitazione principale e appartamento locato
 *   con la cedolare secca (quadro B, cedolare nel 730-3), relazione
 *   occasionale (rigo D5), figlio a carico, bonus edilizi e mobili,
 *   risparmio energetico, spese di istruzione e contributi previdenziali
 *   inseriti a mano (quadro E), conto in Svizzera con gli interessi a
 *   tassazione ordinaria e il credito per l'imposta estera (righi M31 e
 *   G4), azioni statunitensi (dividendi a imposta sostitutiva, cessione in
 *   plusvalenza: righi M31 e T11-T12), IVAFE (quadro W).
 */
class Modello730Demo2025Fixture extends BaseFixture
{

    #[\Override]
    protected function setDependencies(): void
    {
        $this->addDependency(StudioFixture::class)
                ->addDependency(ProfessionistaMariniFixture::class)
                ->addDependency(IntermediarioMariniFixture::class)
                ->addDependency(SoggettoAlfaFixture::class);
    }

    #[\Override]
    public function setEntity(): void
    {
        $studio = $this->getEntityByFixtureName(StudioFixture::class);
        $marini = $this->getEntityByFixtureName(ProfessionistaMariniFixture::class);
        // studio del professionista (domicilio nel 730-4)
        $this->indirizzo($marini, TipoIndirizzo::sedeOperativa, 'Via Larga', '12', '20122', 'F205');

        $marino = $this->persona($studio, 'C083', 'MARINO', 'LUCA', Sesso::maschio, '1986-03-26', 'D969', 'Via Garibaldi', '18', '16124', 'D969', 'Dipendente a tempo determinato, due Certificazioni Uniche, 730 senza sostituto');
        // telefono fisso con il prefisso separato e cellulare (caselle del frontespizio stampato)
        $this->recapito($marino, '010 2468135', TipoRecapito::telefono);
        $this->recapito($marino, '347 1122334', TipoRecapito::cellulare, false);
        foreach ([
            ['02345670109', 'TRATTORIA DEL PORTO S.A.S.', '2024-09-16', '2025-07-05', [Punti::DETERMINATO => 3144.48, Punti::GIORNI_LAVORO => 186, Punti::CODICE_TRATTAMENTO_INTEGRATIVO => 2,
                    Punti::TIPOLOGIA_RIDUZIONE => 1, Punti::REDDITI_ART_49 => 3144.48, Punti::GIORNI_RIDUZIONE => 186, Punti::CODICE_SOMMA_ESENTE => 1, Punti::SOMMA_ESENTE => 223.26]],
            ['03456780102', 'LOGISTICA LIGURE S.P.A.', '2025-07-14', '2025-09-30', [Punti::DETERMINATO => 5628.45, Punti::GIORNI_LAVORO => 79, Punti::CODICE_TRATTAMENTO_INTEGRATIVO => 2,
                    Punti::TIPOLOGIA_RIDUZIONE => 1, Punti::REDDITI_ART_49 => 5628.45, Punti::GIORNI_RIDUZIONE => 79, Punti::CODICE_SOMMA_ESENTE => 1, Punti::SOMMA_ESENTE => 270.17]],
        ] as [$codiceFiscale, $denominazione, $inizio, $cessazione, $punti]) {
            $this->certificazione($studio, $marino, $codiceFiscale, $denominazione, $inizio, $cessazione, $punti);
        }
        $dichiarazioneMarino = $this->dichiarazione($studio, $marino, $marini, null, true);
        (new Proposta730($this->dataMapper))->proponi($dichiarazioneMarino);

        $ferrara = $this->persona($studio, 'C084', 'FERRARA', 'MARCO', Sesso::maschio, '1978-11-05', 'F205', 'Viale Monza', '140', '20127', 'F205', 'Dipendente di Alfa Consulting, 730 congiunto con la moglie');
        $rizzo = $this->persona($studio, 'C085', 'RIZZO', 'GIULIA', Sesso::femmina, '1958-04-14', 'F205', 'Viale Monza', '140', '20127', 'F205', 'Pensionata, 730 congiunto con il marito');
        $alfa = $this->getEntityByFixtureName(SoggettoAlfaFixture::class);
        $this->certificazione($studio, $ferrara, $alfa->codiceFiscale, 'ALFA CONSULTING S.R.L.', '2016-02-01', null, [Punti::INDETERMINATO => 32000.0, Punti::GIORNI_LAVORO => 365,
            Punti::RITENUTE_IRPEF => 6500.0, Punti::ADDIZIONALE_REGIONALE => 480.0, Punti::ACCONTO_COMUNALE => 60.0, Punti::SALDO_COMUNALE => 150.0, Punti::ACCONTO_COMUNALE_SUCCESSIVO => 65.0, Punti::CODICE_TRATTAMENTO_INTEGRATIVO => 2,
            Punti::TIPOLOGIA_RIDUZIONE => 1, Punti::REDDITI_ART_49 => 32000.0, Punti::GIORNI_RIDUZIONE => 365, Punti::CODICE_SOMMA_ESENTE => 2]);
        $this->certificazione($studio, $rizzo, '80078750587', 'ISTITUTO NAZIONALE DELLA PREVIDENZA SOCIALE', '2018-05-01', null, [Punti::PENSIONE => 18000.0, Punti::GIORNI_PENSIONE => 365,
            Punti::RITENUTE_IRPEF => 3800.0, Punti::ADDIZIONALE_REGIONALE => 260.0, Punti::ACCONTO_COMUNALE => 40.0, Punti::SALDO_COMUNALE => 90.0]);
        $dichiarazioneRizzo = $this->dichiarazione($studio, $rizzo, $marini, null, false);
        (new Proposta730($this->dataMapper))->proponi($dichiarazioneRizzo);
        $dichiarazioneFerrara = $this->dichiarazione($studio, $ferrara, $marini, $alfa, false);
        $dichiarazioneFerrara->dichiarazioneConiuge = $dichiarazioneRizzo;
        $dichiarazioneFerrara->ottoPerMille = OttoPerMille::chiesaCattolica;
        $this->dataMapper->save($dichiarazioneFerrara);
        // spese sanitarie inserite a mano nel 730 (rigo E1, colonna 2): entrano nel calcolo con il motore del Redditi PF
        $quadri = new QuadriDichiarazione($dichiarazioneFerrara, $this->dataMapper);
        $quadri->imposta('QE001002', 2400, 1);
        $quadri->salva();
        (new Proposta730($this->dataMapper))->proponi($dichiarazioneFerrara);
        $this->bruno($studio, $marini, $alfa);
        $this->colomboGalli($studio, $marini);
        $this->fontana($studio, $marini);
        $this->keller($studio, $marini);
        $this->bernasconi($studio, $marini);
        $this->versioni($studio, $marini, $alfa);
        $this->assistenza($studio, $marini, $alfa);
        $this->addEntity($dichiarazioneFerrara);
    }

    /**
     * Versioni successive di 730 presentati:
     *
     * - Sara De Luca, dipendente di Alfa Consulting: dopo il 730 (credito
     *   IRPEF in parte compensato con l'F24) porta altre spese sanitarie e
     *   presenta il 730 integrativo con il codice 1; ha già usato 60 euro
     *   del credito con l'F24 (rigo F10) e il sostituto le rimborsa la
     *   differenza (righi da 171 a 178, 730-4 integrativo);
     * - Paolo Greco, senza sostituto: il professionista ha riconosciuto per
     *   errore la detrazione di un'erogazione liberale non documentata e
     *   trasmette il 730 rettificativo con il codice 2 (visto infedele);
     * - Anna Costa, dipendente di Alfa Consulting: errori del professionista
     *   su spese sanitarie ed erogazioni liberali, la contribuente non
     *   presenta una nuova dichiarazione e il professionista trasmette la
     *   comunicazione dei dati rettificati (fornitura 73C26).
     */
    private function versioni(Studio $studio, Soggetto $marini, Soggetto $alfa): void
    {
        $versioni = new Versioni730($this->dataMapper);
        $deLuca = $this->persona($studio, 'C093', 'DE LUCA', 'SARA', Sesso::femmina, '1984-02-12', 'F205', 'Via Padova', '25', '20127', 'F205',
                'Dipendente di Alfa Consulting, 730 presentato e 730 integrativo per altre spese sanitarie');
        $this->certificazione($studio, $deLuca, $alfa->codiceFiscale, 'ALFA CONSULTING S.R.L.', '2019-09-01', null, [Punti::INDETERMINATO => 28000.0, Punti::GIORNI_LAVORO => 365,
            Punti::RITENUTE_IRPEF => 3800.0, Punti::ADDIZIONALE_REGIONALE => 450.0, Punti::ACCONTO_COMUNALE => 50.0, Punti::SALDO_COMUNALE => 130.0, Punti::ACCONTO_COMUNALE_SUCCESSIVO => 55.0,
            Punti::CODICE_TRATTAMENTO_INTEGRATIVO => 2, Punti::TIPOLOGIA_RIDUZIONE => 1, Punti::REDDITI_ART_49 => 28000.0, Punti::GIORNI_RIDUZIONE => 365, Punti::CODICE_SOMMA_ESENTE => 2]);
        $originale = $this->presentata($this->dichiarazione($studio, $deLuca, $marini, $alfa, false), ['QE001002' => 1200, 'QI001001' => 100]);
        $integrativo = $versioni->crea($originale, 'integrativo');
        $integrativo->dataConsegna = new SismaDate('2026-10-15');
        $this->dataMapper->save($integrativo);
        $this->imposta($integrativo, ['QE001002' => 3200, 'QF010001' => 60]);

        $greco = $this->persona($studio, 'C094', 'GRECO', 'PAOLO', Sesso::maschio, '1970-07-08', 'H501', 'Via Nizza', '50', '10125', 'L219',
                'Rapporto di lavoro cessato a ottobre, 730 senza sostituto e 730 rettificativo del professionista (visto infedele)');
        $this->certificazione($studio, $greco, '04567890126', 'OFFICINE TORINESI S.R.L.', '2018-03-01', '2025-10-31', [Punti::INDETERMINATO => 20000.0, Punti::GIORNI_LAVORO => 304,
            Punti::RITENUTE_IRPEF => 3500.0, Punti::ADDIZIONALE_REGIONALE => 300.0, Punti::SALDO_COMUNALE => 100.0, Punti::CODICE_TRATTAMENTO_INTEGRATIVO => 2,
            Punti::TIPOLOGIA_RIDUZIONE => 1, Punti::REDDITI_ART_49 => 20000.0, Punti::GIORNI_RIDUZIONE => 304, Punti::CODICE_SOMMA_ESENTE => 2]);
        $originale = $this->presentata($this->dichiarazione($studio, $greco, $marini, null, true), ['QE008001' => 61, 'QE008002' => 1000]);
        $rettificativo = $versioni->crea($originale, 'rettificativo');
        $rettificativo->codiceRettificativo = 2;
        $this->dataMapper->save($rettificativo);
        $this->imposta($rettificativo, ['QE008001' => null, 'QE008002' => null]);

        $costa = $this->persona($studio, 'C095', 'COSTA', 'ANNA', Sesso::femmina, '1990-09-30', 'D969', 'Via XX Settembre', '10', '16121', 'D969',
                'Dipendente di Alfa Consulting, 730 presentato e comunicazione dei dati rettificati del professionista');
        $this->certificazione($studio, $costa, $alfa->codiceFiscale, 'ALFA CONSULTING S.R.L.', '2021-04-01', null, [Punti::INDETERMINATO => 24000.0, Punti::GIORNI_LAVORO => 365,
            Punti::RITENUTE_IRPEF => 4300.0, Punti::ADDIZIONALE_REGIONALE => 380.0, Punti::ACCONTO_COMUNALE => 40.0, Punti::SALDO_COMUNALE => 110.0,
            Punti::CODICE_TRATTAMENTO_INTEGRATIVO => 2, Punti::TIPOLOGIA_RIDUZIONE => 1, Punti::REDDITI_ART_49 => 24000.0, Punti::GIORNI_RIDUZIONE => 365, Punti::CODICE_SOMMA_ESENTE => 2]);
        $originale = $this->presentata($this->dichiarazione($studio, $costa, $marini, $alfa, false), ['QE001002' => 900, 'QE008001' => 61, 'QE008002' => 500]);
        $comunicazione = $versioni->crea($originale, 'comunicazione');
        $this->imposta($comunicazione, ['QE001002' => 700, 'QE008001' => null, 'QE008002' => null]);
    }

    /**
     * Assistenza fiscale prestata da un CAF e da un'associazione
     * professionale:
     *
     * - Matteo Ricci, dipendente di Alfa Consulting, presenta il 730 al CAF
     *   Dipendenti Lombardia (sede centrale, responsabile dell'assistenza
     *   fiscale Laura Ferri), che lo trasmette;
     * - Chiara Moretti, senza sostituto, presenta il 730 allo Studio
     *   Associato Marini e Partner; il dott. Marini firma il 730-3 con il
     *   visto e lo studio associato trasmette.
     */
    private function assistenza(Studio $studio, Soggetto $marini, Soggetto $alfa): void
    {
        $demo = new AziendaDemo($this->dataMapper);
        $caf = $demo->creaSocieta($studio, 'F003', '09778800152', 'CAF Dipendenti Lombardia S.r.l.', NaturaGiuridica::societaResponsabilitaLimitata, '69.20.01',
                PeriodicitaIva::mensile, 'F205', 'Corso Buenos Aires 40', '20124');
        $caf->clienteStudio = false;
        $this->dataMapper->save($caf);
        $this->recapito($caf, 'assistenza730@cafdipendentilombardia.example');
        $responsabile = $this->persona($studio, 'F004', 'FERRI', 'LAURA', Sesso::femmina, '1972-01-18', 'F205', 'Corso Buenos Aires', '40', '20124', 'F205',
                'Responsabile dell\'assistenza fiscale del CAF Dipendenti Lombardia');
        $responsabile->clienteStudio = false;
        $this->dataMapper->save($responsabile);
        $ricci = $this->persona($studio, 'C096', 'RICCI', 'MATTEO', Sesso::maschio, '1992-06-03', 'F205', 'Via Ripamonti', '88', '20141', 'F205',
                'Dipendente di Alfa Consulting, 730 presentato al CAF Dipendenti Lombardia');
        $this->certificazione($studio, $ricci, $alfa->codiceFiscale, 'ALFA CONSULTING S.R.L.', '2022-03-01', null, [Punti::INDETERMINATO => 26000.0, Punti::GIORNI_LAVORO => 365,
            Punti::RITENUTE_IRPEF => 4500.0, Punti::ADDIZIONALE_REGIONALE => 400.0, Punti::ACCONTO_COMUNALE => 45.0, Punti::SALDO_COMUNALE => 120.0,
            Punti::CODICE_TRATTAMENTO_INTEGRATIVO => 2, Punti::TIPOLOGIA_RIDUZIONE => 1, Punti::REDDITI_ART_49 => 26000.0, Punti::GIORNI_RIDUZIONE => 365, Punti::CODICE_SOMMA_ESENTE => 2]);
        $dichiarazione = $this->dichiarazione($studio, $ricci, $marini, $alfa, false);
        $dichiarazione->vistoProfessionista = null;
        $dichiarazione->vistoCaf = $caf;
        $dichiarazione->vistoResponsabileCaf = $responsabile;
        $dichiarazione->numeroAlboCaf = '123';
        $this->dataMapper->save($dichiarazione);
        $this->imposta($dichiarazione, ['QE001002' => 800]);

        $associazione = $demo->creaSocieta($studio, 'F005', '09667700141', 'Studio Associato Marini e Partner', NaturaGiuridica::studioAssociato, '69.20.11',
                PeriodicitaIva::mensile, 'F205', 'Via Larga 12', '20122');
        $associazione->clienteStudio = false;
        $this->dataMapper->save($associazione);
        $this->recapito($associazione, 'studio@marinipartner.example');
        $moretti = $this->persona($studio, 'C097', 'MORETTI', 'CHIARA', Sesso::femmina, '1988-12-21', 'F205', 'Via Tortona', '15', '20144', 'F205',
                'Rapporto di lavoro cessato, 730 senza sostituto presentato allo studio associato');
        $this->certificazione($studio, $moretti, '06789010151', 'STUDIO GRAFICO NAVIGLI S.R.L.', '2021-02-01', '2025-09-30', [Punti::INDETERMINATO => 18000.0, Punti::GIORNI_LAVORO => 273,
            Punti::RITENUTE_IRPEF => 2900.0, Punti::ADDIZIONALE_REGIONALE => 250.0, Punti::SALDO_COMUNALE => 90.0, Punti::CODICE_TRATTAMENTO_INTEGRATIVO => 2,
            Punti::TIPOLOGIA_RIDUZIONE => 1, Punti::REDDITI_ART_49 => 18000.0, Punti::GIORNI_RIDUZIONE => 273, Punti::CODICE_SOMMA_ESENTE => 2]);
        $dichiarazione = $this->dichiarazione($studio, $moretti, $marini, null, true);
        $dichiarazione->associazioneProfessionale = $associazione;
        $this->dataMapper->save($dichiarazione);
        (new Proposta730($this->dataMapper))->proponi($dichiarazione);
    }

    private function recapito(Soggetto $soggetto, string $valore, TipoRecapito $tipo = TipoRecapito::email, bool $principale = true): void
    {
        $recapito = new Recapito($this->dataMapper);
        $recapito->soggetto = $soggetto;
        $recapito->tipoRecapito = $tipo;
        $recapito->valore = $valore;
        $recapito->principale = $principale;
        $this->dataMapper->save($recapito);
    }

    /**
     * 730 con i valori inseriti a mano, proposto e segnato come presentato.
     */
    private function presentata(Dichiarazione $dichiarazione, array $valori): Dichiarazione
    {
        $this->imposta($dichiarazione, $valori);
        $dichiarazione->stato = StatoDichiarazione::presentata;
        $dichiarazione->dataPresentazione = new SismaDate('2026-06-20');
        $this->dataMapper->save($dichiarazione);
        return $dichiarazione;
    }

    private function imposta(Dichiarazione $dichiarazione, array $valori): void
    {
        $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper);
        foreach ($valori as $codice => $valore) {
            $quadri->imposta($codice, $valore, 1);
        }
        $quadri->salva();
        (new Proposta730($this->dataMapper))->proponi($dichiarazione);
    }

    /**
     * 730 congiunto senza sostituto con i domicili fiscali in regioni
     * diverse: due rapporti di lavoro nell'anno per ciascun coniuge, imposte
     * a debito da versare con l'F24, addizionali del coniuge nei righi da
     * 241 a 243 del 730-3.
     */
    private function colomboGalli(Studio $studio, Soggetto $marini): void
    {
        $colombo = $this->persona($studio, 'C088', 'COLOMBO', 'ANDREA', Sesso::maschio, '1983-02-17', 'L219', 'Corso Vittorio Emanuele II', '45', '10125', 'L219',
                'Due datori di lavoro nell\'anno, 730 congiunto senza sostituto con la moglie (domicilio a Milano)');
        $galli = $this->persona($studio, 'C089', 'GALLI', 'SARA', Sesso::femmina, '1987-09-08', 'F205', 'Via Padova', '72', '20127', 'F205',
                'Due datori di lavoro nell\'anno, 730 congiunto senza sostituto con il marito (domicilio a Torino)');
        foreach ([
            [$colombo, '04567890126', 'OFFICINE TORINESI S.R.L.', '2023-03-01', '2025-06-30', 14000.0, 181, 1200.0, 190.0, 100.0],
            [$colombo, '05678900126', 'MECCANICA SUBALPINA S.P.A.', '2025-07-01', '2025-12-31', 16000.0, 184, 1400.0, 220.0, 110.0],
            [$galli, '06789010151', 'STUDIO GRAFICO NAVIGLI S.R.L.', '2024-01-08', '2025-05-31', 12000.0, 151, 900.0, 140.0, 70.0],
            [$galli, '07890120152', 'LIBRERIE LOMBARDE S.R.L.', '2025-06-01', '2025-12-31', 14000.0, 214, 1100.0, 170.0, 80.0],
        ] as [$persona, $codiceFiscale, $denominazione, $inizio, $cessazione, $reddito, $giorni, $irpef, $regionale, $comunale]) {
            $this->certificazione($studio, $persona, $codiceFiscale, $denominazione, $inizio, $cessazione, [Punti::INDETERMINATO => $reddito, Punti::GIORNI_LAVORO => $giorni,
                Punti::RITENUTE_IRPEF => $irpef, Punti::ADDIZIONALE_REGIONALE => $regionale, Punti::SALDO_COMUNALE => $comunale, Punti::CODICE_TRATTAMENTO_INTEGRATIVO => 2,
                Punti::TIPOLOGIA_RIDUZIONE => 1, Punti::REDDITI_ART_49 => $reddito, Punti::GIORNI_RIDUZIONE => $giorni, Punti::CODICE_SOMMA_ESENTE => 2]);
        }
        $dichiarazioneGalli = $this->dichiarazione($studio, $galli, $marini, null, false);
        (new Proposta730($this->dataMapper))->proponi($dichiarazioneGalli);
        $dichiarazioneColombo = $this->dichiarazione($studio, $colombo, $marini, null, true);
        $dichiarazioneColombo->dichiarazioneConiuge = $dichiarazioneGalli;
        $this->dataMapper->save($dichiarazioneColombo);
        (new Proposta730($this->dataMapper))->proponi($dichiarazioneColombo);
    }

    /**
     * Frontaliere in Svizzera con l'imposta sostitutiva (rigo M38), arretrati
     * a tassazione separata (rigo M6, acconto del 20 per cento nel rigo 96),
     * rivalutazione di un terreno e di una partecipazione (righi M76 e
     * T116): valori inseriti a mano nel 730, senza sostituto.
     */
    private function fontana(Studio $studio, Soggetto $marini): void
    {
        $fontana = $this->persona($studio, 'C090', 'FONTANA', 'DAVIDE', Sesso::maschio, '1981-05-12', 'C933', 'Via Borgovico', '33', '22100', 'C933',
                'Frontaliere in Svizzera con imposta sostitutiva, arretrati, terreno e partecipazione rivalutati, 730 senza sostituto');
        $dichiarazione = $this->dichiarazione($studio, $fontana, $marini, null, true);
        $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper);
        foreach (['QM038001' => 52000, 'QM038002' => 6400, 'QM038003' => 300, 'QM006001' => 2500,
            'QM076001' => 40000, 'QM076002' => 7200, 'QM076004' => 7200, 'QM076005' => 1,
            'QT116001' => 30000, 'QT116002' => 5400, 'QT116004' => 5400, 'QT116005' => 1] as $codice => $valore) {
            $quadri->imposta($codice, $valore, 1);
        }
        $quadri->salva();
        (new Proposta730($this->dataMapper))->proponi($dichiarazione);
    }

    /**
     * Pensionata trasferita dalla Germania in un piccolo comune del
     * Mezzogiorno con l'imposta sostitutiva del 7 per cento (righi da M51 a
     * M54), amministratrice del suo condominio (quadro K): senza sostituto.
     */
    private function keller(Studio $studio, Soggetto $marini): void
    {
        $keller = $this->persona($studio, 'C091', 'KELLER', 'MARTA', Sesso::femmina, '1955-03-20', 'Z112', 'Via Libertà', '10', '89861', 'L452',
                'Pensionata tedesca a Tropea con imposta sostitutiva dei pensionati esteri, amministratrice di condominio, 730 senza sostituto');
        $germania = (new NazioneModel($this->dataMapper))->getByCodice('Z112');
        $keller->comuneNascita = null;
        $keller->nazioneNascita = $germania;
        $keller->cittadinanza = $germania;
        $this->dataMapper->save($keller);
        $dichiarazione = $this->dichiarazione($studio, $keller, $marini, null, true);
        $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper);
        foreach (['QM051001' => 1, 'QM051002' => 2025, 'QM051003' => 'L452', 'QM051004' => 1, 'QM053001' => '094',
            'QM054001' => '094', 'QM054002' => 24000, 'QM054003' => 26000,
            'QK001001' => '96123450783', 'QK001002' => 'CONDOMINIO VILLA DEL MARE',
            'QK004001' => '02987650799', 'QK004002' => 'PULIZIE TIRRENO SRL', 'QK004008' => 1800] as $codice => $valore) {
            $quadri->imposta($codice, $valore, 1);
        }
        $quadri->salva();
        (new Proposta730($this->dataMapper))->proponi($dichiarazione);
    }

    /**
     * Residente a Campione d'Italia (quadro L): pensione e un reddito
     * diverso prodotto in euro (rigo D4, lottizzazione) agevolato con
     * l'abbattimento e la riduzione dell'imposta; senza sostituto.
     */
    private function bernasconi(Studio $studio, Soggetto $marini): void
    {
        $bernasconi = $this->persona($studio, 'C092', 'BERNASCONI', 'LUCIA', Sesso::femmina, '1960-07-03', 'B513', 'Piazza Roma', '5', '22061', 'B513',
                'Pensionata residente a Campione d\'Italia con un reddito diverso agevolato (quadro L), 730 senza sostituto');
        $this->certificazione($studio, $bernasconi, '80078750587', 'ISTITUTO NAZIONALE DELLA PREVIDENZA SOCIALE', '2020-08-01', null, [Punti::PENSIONE => 20000.0, Punti::GIORNI_PENSIONE => 365,
            Punti::RITENUTE_IRPEF => 3600.0, Punti::ADDIZIONALE_REGIONALE => 300.0]);
        $dichiarazione = $this->dichiarazione($studio, $bernasconi, $marini, null, true);
        $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper);
        foreach (['QD004003' => 1, 'QD004004' => 5000, 'QD004005' => 1000, 'QL001001' => 6, 'QL001002' => 4000] as $codice => $valore) {
            $quadri->imposta($codice, $valore, 1);
        }
        $quadri->salva();
        (new Proposta730($this->dataMapper))->proponi($dichiarazione);
    }

    private function bruno(Studio $studio, Soggetto $marini, Soggetto $alfa): void
    {
        $bruno = $this->persona($studio, 'C086', 'BRUNO', 'ELENA', Sesso::femmina, '1975-09-12', 'H501', 'Via Tuscolana', '210', '00181', 'H501', 'Dipendente con immobili, bonus edilizi, attività estere e plusvalenze: 730 con quasi tutti i quadri');
        $figlio = $this->persona($studio, 'C087', 'BRUNO', 'ANDREA', Sesso::maschio, '2003-05-02', 'H501', 'Via Tuscolana', '210', '00181', 'H501', 'Figlio di Elena Bruno, studente');
        (new AziendaDemo($this->dataMapper))->legame($bruno, $figlio, RuoloLegame::figlio, '2003-05-02');
        $this->certificazione($studio, $bruno, $alfa->codiceFiscale, 'ALFA CONSULTING S.R.L.', '2010-04-01', null, [Punti::INDETERMINATO => 38000.0, Punti::GIORNI_LAVORO => 365,
            Punti::RITENUTE_IRPEF => 8200.0, Punti::ADDIZIONALE_REGIONALE => 650.0, Punti::ACCONTO_COMUNALE => 90.0, Punti::SALDO_COMUNALE => 210.0, Punti::ACCONTO_COMUNALE_SUCCESSIVO => 95.0,
            Punti::CODICE_TRATTAMENTO_INTEGRATIVO => 2, Punti::TIPOLOGIA_RIDUZIONE => 1, Punti::REDDITI_ART_49 => 38000.0, Punti::GIORNI_RIDUZIONE => 365, Punti::CODICE_SOMMA_ESENTE => 2]);

        $casa = $this->immobile($studio, $bruno, TipoCatasto::fabbricati, 'H501', '920', '33', '8', 'Via Tuscolana 210', CategoriaCatastale::a2, ['classe' => '4', 'consistenza' => 5.5, 'rendita' => 880.0], UtilizzoImmobile::abitazionePrincipale, 100.0);
        $locato = $this->immobile($studio, $bruno, TipoCatasto::fabbricati, 'F205', '410', '120', '14', 'Via Padova 30', CategoriaCatastale::a3, ['classe' => '3', 'consistenza' => 3.5, 'rendita' => 520.0], UtilizzoImmobile::locatoLiberoMercato, 100.0);
        $contratto = new ContrattoLocazione($this->dataMapper);
        $contratto->immobile = $locato;
        $contratto->tipo = TipoContrattoLocazione::canoneLibero;
        $contratto->conduttore = 'GRECO MARTA';
        $contratto->dataInizio = new SismaDate('2022-02-01');
        $contratto->canoneAnnuo = 8400.0;
        $contratto->cedolareSecca = true;
        $contratto->codiceIdentificativo = 'TNT22T004567000CD';
        $this->dataMapper->save($contratto);
        $this->immobile($studio, $bruno, TipoCatasto::terreni, 'G478', '7', '55', null, null, null, ['qualitaColtura' => 'SEMINATIVO', 'superficie' => 8000.0, 'redditoDominicale' => 95.0, 'redditoAgrario' => 60.0], null, 50.0);
        foreach ([[TipoDetrazioneEdilizia::ristrutturazione, 2022, null, 20000.0, 'Ristrutturazione dell\'appartamento'], [TipoDetrazioneEdilizia::risparmioEnergetico, 2024, 5, 6000.0, 'Infissi e schermature solari'],
            [TipoDetrazioneEdilizia::ristrutturazione, 2025, 3, 9000.0, 'Rifacimento della cucina'], [TipoDetrazioneEdilizia::arredo, 2025, null, 4000.0, 'Mobili della cucina']] as [$tipo, $anno, $codice, $spesa, $descrizione]) {
            $intervento = new InterventoEdilizio($this->dataMapper);
            $intervento->immobile = $casa;
            $intervento->soggetto = $bruno;
            $intervento->tipo = $tipo;
            $intervento->anno = $anno;
            $intervento->tipologia = $tipo === TipoDetrazioneEdilizia::risparmioEnergetico ? $codice : null;
            $intervento->codicePercentuale = $tipo === TipoDetrazioneEdilizia::ristrutturazione ? $codice : null;
            $intervento->spesa = $spesa;
            $intervento->percentualeDetrazione = 50.0;
            $intervento->rateazione = 10;
            $intervento->descrizione = $descrizione;
            $this->dataMapper->save($intervento);
        }

        $occasionale = new CertificazioneAutonomo($this->dataMapper);
        $occasionale->studio = $studio;
        $occasionale->soggetto = $bruno;
        $occasionale->annoImposta = 2025;
        $occasionale->codiceFiscaleSostituto = '80209930587';
        $occasionale->denominazioneSostituto = 'UNIVERSITA DEGLI STUDI DI ROMA LA SAPIENZA';
        $occasionale->causale = 'M';
        $occasionale->ammontareLordo = 1500.0;
        $occasionale->ritenuteAcconto = 300.0;
        $occasionale->speseInerenti = 100.0;
        $this->dataMapper->save($occasionale);
        foreach ([
            [CodiceInvestimentoEstero::contiCorrenti, '071', 'Conto corrente a Lugano', 'UBS Switzerland AG', 9000.0, 11000.0, ['valoreMassimo' => 15000.0, 'tipoProventi' => 'I', 'proventi' => 120.0, 'impostaEstera' => 42.0, 'tassazioneOrdinaria' => true]],
            [CodiceInvestimentoEstero::depositoTitoli, '069', 'Azioni statunitensi in deposito', 'Interactive Brokers LLC', 20000.0, 18000.0, ['tipoProventi' => 'D', 'proventi' => 400.0, 'impostaEstera' => 60.0]],
        ] as [$codice, $stato, $descrizione, $intermediario, $iniziale, $finale, $altri]) {
            $attivita = new AttivitaEstera($this->dataMapper);
            $attivita->studio = $studio;
            $attivita->soggetto = $bruno;
            $attivita->annoImposta = 2025;
            $attivita->codiceInvestimento = $codice;
            $attivita->codiceStatoEstero = $stato;
            $attivita->descrizione = $descrizione;
            $attivita->intermediario = $intermediario;
            $attivita->quota = 100.0;
            $attivita->valoreIniziale = $iniziale;
            $attivita->valoreFinale = $finale;
            foreach ($altri as $campo => $valore) {
                $attivita->$campo = $valore;
            }
            $this->dataMapper->save($attivita);
        }
        $cessione = new CessioneFinanziaria($this->dataMapper);
        $cessione->studio = $studio;
        $cessione->soggetto = $bruno;
        $cessione->annoImposta = 2025;
        $cessione->tipo = CessioneFinanziaria::TITOLI;
        $cessione->dataCessione = new SismaDate('2025-09-15');
        $cessione->descrizione = 'Vendita di 20 azioni Microsoft Corp. (Interactive Brokers)';
        $cessione->corrispettivo = 8000.0;
        $cessione->costo = 6500.0;
        $this->dataMapper->save($cessione);

        $dichiarazione = $this->dichiarazione($studio, $bruno, $marini, $alfa, false);
        $dichiarazione->cinquePerMille = CinquePerMille::ricercaScientifica;
        $dichiarazione->ottoPerMille = OttoPerMille::valdesi;
        $this->dataMapper->save($dichiarazione);
        // oneri inseriti a mano: spese di istruzione (rigo E8, codice 12) e contributi previdenziali (rigo E21); saldo e primo acconto in 5 rate (rigo F6)
        $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper);
        $quadri->imposta('QE008001', 12, 1);
        $quadri->imposta('QE008002', 900, 1);
        $quadri->imposta('QE021001', 600, 1);
        $quadri->imposta('QF006007', 5, 1);
        $quadri->salva();
        (new Proposta730($this->dataMapper))->proponi($dichiarazione);
    }

    /**
     * @param array<string, mixed> $catasto
     */
    private function immobile(Studio $studio, Soggetto $soggetto, TipoCatasto $tipo, string $comune, string $foglio, string $particella, ?string $subalterno, ?string $indirizzo,
            ?CategoriaCatastale $categoria, array $catasto, ?UtilizzoImmobile $utilizzo, float $quota): Immobile
    {
        $immobile = new Immobile($this->dataMapper);
        $immobile->studio = $studio;
        $immobile->tipoCatasto = $tipo;
        $immobile->comune = (new ComuneModel($this->dataMapper))->getByCodice($comune);
        $immobile->foglio = $foglio;
        $immobile->particella = $particella;
        $immobile->subalterno = $subalterno;
        $immobile->indirizzo = $indirizzo;
        $this->dataMapper->save($immobile);
        $dati = new DatiCatastali($this->dataMapper);
        $dati->immobile = $immobile;
        $dati->validoDal = new SismaDate('2000-01-01');
        $dati->causale = CausaleClassamento::costituzione;
        $dati->categoria = $categoria;
        foreach ($catasto as $campo => $valore) {
            $dati->$campo = $valore;
        }
        $this->dataMapper->save($dati);
        $possesso = new Possesso($this->dataMapper);
        $possesso->immobile = $immobile;
        $possesso->soggetto = $soggetto;
        $possesso->titolo = TitoloPossesso::proprieta;
        $possesso->quota = $quota;
        $possesso->validoDal = new SismaDate('2008-06-01');
        $possesso->utilizzo = $utilizzo;
        $this->dataMapper->save($possesso);
        return $immobile;
    }

    private function persona(Studio $studio, string $codice, string $cognome, string $nome, Sesso $sesso, string $nascita, string $comuneNascita,
            string $via, string $civico, string $cap, string $comune, string $note): Soggetto
    {
        $persona = (new AziendaDemo($this->dataMapper))->persona($studio, $codice, CodiceFiscale::calcola($cognome, $nome, $sesso === Sesso::maschio ? 'M' : 'F', new \DateTimeImmutable($nascita), $comuneNascita),
                ucfirst(strtolower($cognome)), ucfirst(strtolower($nome)), $sesso, $nascita, $comuneNascita, $note);
        $persona->clienteStudio = true;
        $this->dataMapper->save($persona);
        $this->indirizzo($persona, TipoIndirizzo::residenza, $via, $civico, $cap, $comune);
        return $persona;
    }

    private function indirizzo(Soggetto $soggetto, TipoIndirizzo $tipo, string $via, string $civico, string $cap, string $comune): void
    {
        $indirizzo = new Indirizzo($this->dataMapper);
        $indirizzo->soggetto = $soggetto;
        $indirizzo->tipoIndirizzo = $tipo;
        $indirizzo->validoDal = new SismaDate('2015-01-01');
        $indirizzo->indirizzo = $via;
        $indirizzo->numeroCivico = $civico;
        $indirizzo->cap = $cap;
        $indirizzo->comune = (new ComuneModel($this->dataMapper))->getByCodice($comune);
        $indirizzo->nazione = (new NazioneModel($this->dataMapper))->getItalia();
        $this->dataMapper->save($indirizzo);
    }

    private function certificazione(Studio $studio, Soggetto $soggetto, string $codiceFiscale, string $denominazione, string $inizio, ?string $cessazione, array $punti): void
    {
        $certificazione = new CertificazioneUnica($this->dataMapper);
        $certificazione->studio = $studio;
        $certificazione->soggetto = $soggetto;
        $certificazione->annoImposta = 2025;
        $certificazione->codiceFiscaleSostituto = $codiceFiscale;
        $certificazione->denominazioneSostituto = $denominazione;
        $certificazione->inizioRapporto = new SismaDate($inizio);
        $certificazione->cessazioneRapporto = $cessazione === null ? null : new SismaDate($cessazione);
        $this->dataMapper->save($certificazione);
        foreach ($punti as $punto => $importo) {
            $valore = new ValoreCertificazioneUnica($this->dataMapper);
            $valore->certificazioneUnica = $certificazione;
            $valore->punto = $punto;
            $valore->valore = (float) $importo;
            $this->dataMapper->save($valore);
        }
    }

    private function dichiarazione(Studio $studio, Soggetto $soggetto, Soggetto $professionista, ?Soggetto $sostituto, bool $senzaSostituto): Dichiarazione
    {
        $dichiarazione = new Dichiarazione($this->dataMapper);
        $dichiarazione->studio = $studio;
        $dichiarazione->soggetto = $soggetto;
        $dichiarazione->modello = ModelloDichiarativo::modello730;
        $dichiarazione->anno = 2025;
        (new Frontespizio($this->dataMapper))->proponi($dichiarazione);
        $dichiarazione->vistoProfessionista = $professionista;
        $dichiarazione->intermediario = $this->getEntityByFixtureName(IntermediarioMariniFixture::class);
        $dichiarazione->impegno = ImpegnoPresentazione::contribuente;
        $dichiarazione->dataImpegno = new SismaDate('2026-06-10');
        $dichiarazione->dataConsegna = new SismaDate('2026-06-10');
        $dichiarazione->sostituto = $sostituto;
        $dichiarazione->senzaSostituto = $senzaSostituto;
        $this->dataMapper->save($dichiarazione);
        return $dichiarazione;
    }
}

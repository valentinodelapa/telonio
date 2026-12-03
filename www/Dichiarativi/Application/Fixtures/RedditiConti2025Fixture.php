<?php

namespace Dichiarativi\Application\Fixtures;

use Anagrafica\Application\Entities\Indirizzo;
use Anagrafica\Application\Enumerations\Sesso;
use Anagrafica\Application\Enumerations\TipoIndirizzo;
use Anagrafica\Application\Models\ComuneModel;
use Anagrafica\Application\Models\NazioneModel;
use Deleghe\Application\Fixtures\IntermediarioStudioFixture;
use Dichiarativi\Application\Entities\CertificazioneUnica;
use Dichiarativi\Application\Entities\Dichiarazione;
use Dichiarativi\Application\Entities\ValoreCertificazioneUnica;
use Dichiarativi\Application\Enumerations\ModelloDichiarativo;
use Dichiarativi\Application\HelperClasses\AziendaDemo;
use Dichiarativi\Application\Services\Frontespizio;
use Dichiarativi\Application\Services\QuadriDichiarazione;
use Dichiarativi\Application\Services\Redditi\PropostaRedditi;
use Dichiarativi\Application\Services\Redditi\PuntiCertificazioneUnica as Punti;
use Dichiarativi\Application\Services\Redditi\VersamentiRedditi;
use SismaFramework\Core\BaseClasses\BaseFixture;
use SismaFramework\Orm\CustomTypes\SismaDate;
use Telonio\Application\Fixtures\StudioFixture;
use Telonio\Application\HelperClasses\CodiceFiscale;

/**
 * Modello Redditi PF 2026 demo di Chiara Conti (anno 2025), cameriera con
 * due rapporti nel settore turistico-alberghiero e della ristorazione e
 * due Certificazioni Uniche non conguagliate:
 * - Hotel Miramare, tempo determinato da aprile a settembre: premio di
 *   risultato tassato in via ordinaria, mance a imposta sostitutiva,
 *   erogazioni in natura, acconti trattenuti con il 730 dell'anno prima;
 * - Ristorante Il Faro, tempo indeterminato da settembre: premio a
 *   imposta sostitutiva, mance a imposta sostitutiva e in parte (rinuncia)
 *   a tassazione ordinaria, altre erogazioni in natura, previdenza
 *   complementare.
 * Settembre (30 giorni) è contato una volta sola nel rigo RC6; il premio
 * tassato in via ordinaria passa all'imposta sostitutiva (rigo RC4, RX5,
 * codice tributo 1816), così le mance entro il 30 per cento dei redditi
 * del settore (rigo RC16, RX6, codice tributo 1838); le erogazioni in
 * natura oltre 1.000 euro concorrono al reddito (rigo RC17); la somma che
 * non concorre al reddito erogata dai due sostituti si restituisce (rigo
 * RN44) perché il reddito complessivo supera 20.000 euro.
 */
class RedditiConti2025Fixture extends BaseFixture
{

    #[\Override]
    protected function setDependencies(): void
    {
        $this->addDependency(StudioFixture::class)
                ->addDependency(IntermediarioStudioFixture::class);
    }

    #[\Override]
    public function setEntity(): void
    {
        $studio = $this->getEntityByFixtureName(StudioFixture::class);
        $demo = new AziendaDemo($this->dataMapper);
        $conti = $demo->persona($studio, 'C082', CodiceFiscale::calcola('CONTI', 'CHIARA', 'F', new \DateTimeImmutable('1995-03-22'), 'A944'),
                'Conti', 'Chiara', Sesso::femmina, '1995-03-22', 'A944', 'Cameriera nel settore turistico-alberghiero, due Certificazioni Uniche');
        $conti->clienteStudio = true;
        $this->dataMapper->save($conti);
        $residenza = new Indirizzo($this->dataMapper);
        $residenza->soggetto = $conti;
        $residenza->tipoIndirizzo = TipoIndirizzo::residenza;
        $residenza->validoDal = new SismaDate('2019-10-01');
        $residenza->indirizzo = 'Via del Pratello';
        $residenza->numeroCivico = '41';
        $residenza->cap = '40122';
        $residenza->comune = (new ComuneModel($this->dataMapper))->getByCodice('A944');
        $residenza->nazione = (new NazioneModel($this->dataMapper))->getItalia();
        $this->dataMapper->save($residenza);

        foreach ([
            ['03456780401', 'HOTEL MIRAMARE S.R.L.', '2025-04-01', '2025-09-30', [Punti::DETERMINATO => 14000.0, Punti::GIORNI_LAVORO => 183, Punti::RITENUTE_IRPEF => 2050.0,
                    Punti::ADDIZIONALE_REGIONALE => 180.0, Punti::SALDO_COMUNALE => 60.0, Punti::PRIMO_ACCONTO_IRPEF_730 => 150.0, Punti::SECONDO_ACCONTO_IRPEF_730 => 220.0,
                    Punti::ACCONTO_COMUNALE_730 => 30.0, Punti::PREMI_CODICE => 1, Punti::PREMI_ORDINARIA => 1000.0, Punti::EROGAZIONI_IN_NATURA => 600.0,
                    Punti::MANCE_REDDITO_TURISTICO => 14000.0, Punti::MANCE_SOSTITUTIVA => 2500.0, Punti::MANCE_RITENUTE => 125.0,
                    Punti::TIPOLOGIA_RIDUZIONE => 1, Punti::REDDITI_ART_49 => 14000.0, Punti::GIORNI_RIDUZIONE => 183, Punti::CODICE_SOMMA_ESENTE => 1, Punti::SOMMA_ESENTE => 742.0]],
            ['04567890373', 'RISTORANTE IL FARO S.R.L.', '2025-09-01', null, [Punti::INDETERMINATO => 9000.0, Punti::GIORNI_LAVORO => 122, Punti::RITENUTE_IRPEF => 1150.0,
                    Punti::ADDIZIONALE_REGIONALE => 110.0, Punti::ACCONTO_COMUNALE_SUCCESSIVO => 25.0, Punti::PREMI_CODICE => 1, Punti::PREMI_SOSTITUTIVA => 800.0, Punti::PREMI_RITENUTE => 40.0,
                    Punti::EROGAZIONI_IN_NATURA => 500.0, Punti::MANCE_REDDITO_TURISTICO => 9000.0, Punti::MANCE_SOSTITUTIVA => 1500.0, Punti::MANCE_RITENUTE => 75.0,
                    Punti::MANCE_ORDINARIA => 1000.0, Punti::CODICE_PREVIDENZA => 1, Punti::PREVIDENZA_DEDOTTA => 600.0,
                    Punti::TIPOLOGIA_RIDUZIONE => 1, Punti::REDDITI_ART_49 => 9000.0, Punti::GIORNI_RIDUZIONE => 122, Punti::CODICE_SOMMA_ESENTE => 1, Punti::SOMMA_ESENTE => 477.0]],
        ] as [$codiceFiscale, $denominazione, $inizio, $cessazione, $punti]) {
            $certificazione = new CertificazioneUnica($this->dataMapper);
            $certificazione->studio = $studio;
            $certificazione->soggetto = $conti;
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

        $dichiarazione = new Dichiarazione($this->dataMapper);
        $dichiarazione->studio = $studio;
        $dichiarazione->soggetto = $conti;
        $dichiarazione->modello = ModelloDichiarativo::redditiPf;
        $dichiarazione->anno = 2025;
        (new Frontespizio($this->dataMapper))->proponi($dichiarazione);
        $this->dataMapper->save($dichiarazione);
        $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper);
        (new PropostaRedditi($this->dataMapper))->proponi($dichiarazione, $quadri);
        $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper);
        $versamenti = new VersamentiRedditi($this->dataMapper);
        $versamenti->registraVersamenti($dichiarazione, $quadri);
        $versamenti->registraCrediti($dichiarazione, $quadri);
        $this->addEntity($dichiarazione);
    }
}

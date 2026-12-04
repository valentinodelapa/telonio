<?php

namespace Dichiarativi\Application\Services\Modello730;

use Dichiarativi\Application\Entities\Dichiarazione;
use Dichiarativi\Application\Enumerations\ModelloDichiarativo;
use Dichiarativi\Application\Models\DichiarazioneModel;
use Dichiarativi\Application\Services\QuadriDichiarazione;
use Dichiarativi\Application\Services\Redditi\CertificazioniLavoro;
use Dichiarativi\Application\Services\Redditi\PropostaRedditi;
use Dichiarativi\Application\Services\Redditi\PuntiCertificazioneUnica as Punti;
use Dichiarativi\Application\Services\Redditi\VersamentiRedditi;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\HelperClasses\DataMapper;

/**
 * Proposta del modello 730 con il motore di calcolo del modello Redditi PF:
 * nei casi in cui si può usare il 730 i due modelli hanno le stesse regole
 * e righi quasi uguali.
 *
 * 1. i valori inseriti a mano nel 730 diventano valori manuali di una
 *    dichiarazione Redditi PF dello stesso contribuente e anno, tenuta in
 *    memoria e mai salvata (Corrispondenze730::versoRedditi);
 * 2. la proposta del Redditi PF la completa dagli archivi della suite
 *    (immobili, Certificazioni Uniche, oneri, interventi edilizi...) e
 *    calcola imposte e risultato;
 * 3. i campi del 730 sono proposti da quelli del PF
 *    (Corrispondenze730::daRedditi); il rigo F1 ha gli acconti per rata
 *    (deleghe con i codici tributo 4033, 4034, 3843, 1840 e 1841, e acconti
 *    trattenuti con il 730 dell'anno prima, punti 121-127 della CU).
 *
 * Il prospetto di liquidazione (730-3) viene dai risultati del PF
 * (Liquidazione730). La dichiarazione Redditi PF calcolata resta disponibile (getRedditi())
 * per il prospetto di liquidazione.
 */
class Proposta730
{

    /** Quadri del Redditi PF che il 730 non accoglie: redditi d'impresa, di lavoro autonomo abituale, di partecipazione e altri */
    public const QUADRI_ESCLUSI = ['RD', 'RE', 'RF', 'RG', 'RH', 'LM', 'RJ', 'RQ', 'RR', 'RS', 'RU'];

    private ?QuadriDichiarazione $redditi = null;

    public function __construct(private DataMapper $dataMapper = new DataMapper())
    {

    }

    public function getRedditi(): ?QuadriDichiarazione
    {
        return $this->redditi;
    }

    /**
     * @return string[] avvisi della proposta
     */
    public function proponi(Dichiarazione $dichiarazione, ?QuadriDichiarazione $quadri = null, bool $salva = true): array
    {
        $quadri ??= new QuadriDichiarazione($dichiarazione, $this->dataMapper);
        $corrispondenze = new Corrispondenze730($dichiarazione->getAnnoModello());

        $pf = new Dichiarazione($this->dataMapper);
        $pf->studio = $dichiarazione->studio;
        $pf->soggetto = $dichiarazione->soggetto;
        $pf->modello = ModelloDichiarativo::redditiPf;
        $pf->anno = $dichiarazione->anno;
        foreach (['ottoPerMille', 'finalitaStato', 'cinquePerMille', 'beneficiarioCinquePerMille', 'duePerMille'] as $scelta) {
            $pf->$scelta = $dichiarazione->$scelta;
        }
        $redditi = $this->redditi = new QuadriDichiarazione($pf, $this->dataMapper);
        $corrispondenze->versoRedditi($quadri, $redditi);
        $avvisi = (new PropostaRedditi($this->dataMapper))->proponi($pf, $redditi, false);

        $moduli = max(1, max($quadri->getModuli() ?: [1]));
        for ($modulo = 1; $modulo <= $moduli; $modulo++) {
            $quadri->usaModulo($modulo)->avviaProposta(...$dichiarazione->modello->getQuadri());
        }
        $quadri->usaModulo(1);
        $corrispondenze->daRedditi($redditi, $quadri);
        // ritenute dei righi D3 e D5: nel PF sono nel totale dei righi RL23 e RL20, sul rigo del 730 se è uno solo
        foreach (['QD003' => ['RL023002', '003'], 'QD005' => ['RL020001', '004']] as $rigo => [$totale, $colonna]) {
            $righi = array_filter($quadri->getModuli(), fn(int $modulo) => $quadri->get($rigo . '002', $modulo) !== null);
            $ritenute = $redditi->getImporto($totale, 1);
            if (($ritenute > 0) && (count($righi) === 1)) {
                $quadri->proponi($rigo . $colonna, $ritenute, reset($righi));
            } elseif ($ritenute > 0) {
                $avvisi[] = sprintf('Rigo %s: ritenute d\'acconto di %d euro da ripartire a mano tra i righi dei vari moduli.', substr($rigo, 1, 1) . (int) substr($rigo, 2), $ritenute);
            }
        }
        // rigo C14, colonna 1: codice del punto 390 della CU, obbligatorio con i redditi di lavoro dipendente (tipi 2, 3, 4, 8 e 9 dei righi da C1 a C3)
        $dipendente = false;
        foreach ($quadri->getModuli() as $modulo) {
            for ($rigo = 1; $rigo <= 3; $rigo++) {
                $dipendente = $dipendente || in_array($quadri->getImporto(sprintf('QC%03d001', $rigo), $modulo), [2, 3, 4, 8, 9], true);
            }
        }
        if ($dipendente && ($quadri->get('QC014001', 1) === null)) {
            $quadri->proponi('QC014001', 2, 1);
            $avvisi[] = 'Rigo C14, colonna 1: le Certificazioni Uniche non hanno il punto 390 (codice del trattamento integrativo); proposto il codice 2 (trattamento non erogato), da verificare.';
        }
        $this->proponiAcconti($quadri, $dichiarazione, CertificazioniLavoro::carica($this->dataMapper, $dichiarazione->soggetto, $dichiarazione->anno));
        (new Liquidazione730($this->dataMapper))->proponi($dichiarazione, $redditi, $quadri);

        // congiunta: acconti IRPEF sulla somma dei righi differenza di segno opposto (circolare, par. 19.26.9) e, senza sostituto, saldo complessivo
        // con gli acconti compensati internamente (par. 18.8): si ricalcolano per i due coniugi, anche nella dichiarazione dell'altro
        $altro = $this->getAltraDichiarazione($dichiarazione);
        $quadriAltro = null;
        if ($altro !== null) {
            $quadriAltro = new QuadriDichiarazione($altro, $this->dataMapper);
            Liquidazione730::proponiAcconti($quadri, $quadriAltro);
            Liquidazione730::proponiAcconti($quadriAltro, $quadri);
            $dichiarante = $dichiarazione->dichiarazioneConiuge !== null ? $dichiarazione : $altro;
            [$quadriDichiarante, $quadriConiuge] = $dichiarante === $dichiarazione ? [$quadri, $quadriAltro] : [$quadriAltro, $quadri];
            Liquidazione730::proponiCompensati($quadriDichiarante, $quadriConiuge, $dichiarante->senzaSostituto);
        }
        $esclusi = [];
        foreach ($redditi->getModuli() as $modulo) {
            array_push($esclusi, ...array_intersect($redditi->getQuadriCompilati($modulo), self::QUADRI_ESCLUSI));
        }
        if (count($esclusi) > 0) {
            $avvisi[] = 'Il contribuente ha redditi che il 730 non accoglie (quadri ' . implode(', ', array_unique($esclusi)) . ' del modello Redditi PF): va presentato il modello Redditi PF.';
        }
        array_push($avvisi, ...$quadri->getDifferenzeManuali());
        $avvisi = array_values(array_unique($avvisi));
        if ($salva) {
            $quadri->salva();
            $quadriAltro?->salva();
            $dichiarazione->dataElaborazione = new SismaDateTime();
            $dichiarazione->avvisi = count($avvisi) > 0 ? implode("\n", $avvisi) : null;
            $this->dataMapper->save($dichiarazione);
        }
        return $avvisi;
    }

    /**
     * L'altra dichiarazione della congiunta: quella del coniuge per il
     * dichiarante, quella del dichiarante per il coniuge.
     */
    private function getAltraDichiarazione(Dichiarazione $dichiarazione): ?Dichiarazione
    {
        if ($dichiarazione->dichiarazioneConiuge !== null) {
            return $dichiarazione->dichiarazioneConiuge;
        }
        if (isset($dichiarazione->id) === false) {
            return null;
        }
        foreach ((new DichiarazioneModel($this->dataMapper))->getByModello(ModelloDichiarativo::modello730) as $altra) {
            if ($altra->dichiarazioneConiuge?->id === $dichiarazione->id) {
                return $altra;
            }
        }
        return null;
    }

    /**
     * Rigo F1: acconti IRPEF (prima e seconda rata), addizionale comunale e
     * cedolare secca dell'anno versati con F24 o trattenuti dal sostituto
     * con il 730 dell'anno prima.
     */
    private function proponiAcconti(QuadriDichiarazione $quadri, Dichiarazione $dichiarazione, CertificazioniLavoro $certificazioni): void
    {
        $versati = VersamentiRedditi::getVersatiPerCodici($this->dataMapper, $dichiarazione->soggetto, $dichiarazione->anno, ['4033', '4034', '3843', '1840', '1841']);
        foreach ([1 => ['4033', Punti::PRIMO_ACCONTO_IRPEF_730], 2 => ['4034', Punti::SECONDO_ACCONTO_IRPEF_730], 3 => ['3843', Punti::ACCONTO_COMUNALE_730],
            5 => ['1840', Punti::PRIMO_ACCONTO_CEDOLARE_730], 6 => ['1841', Punti::SECONDO_ACCONTO_CEDOLARE_730]] as $colonna => [$tributo, $punto]) {
            $quadri->proponi(sprintf('QF001%03d', $colonna), ((int) round($versati[$tributo]) + $certificazioni->somma($punto)) ?: null, 1);
        }
    }
}

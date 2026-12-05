<?php

namespace Dichiarativi\Application\Entities;

use Anagrafica\Application\Entities\Soggetto;
use Contabilita\Application\Enumerations\CodiceCaricaIva;
use Contabilita\Application\Enumerations\ImpegnoPresentazione;
use Deleghe\Application\Entities\Intermediario;
use Dichiarativi\Application\Enumerations\CanoneRai;
use Dichiarativi\Application\Enumerations\CinquePerMille;
use Dichiarativi\Application\Enumerations\ModalitaSaldo;
use Dichiarativi\Application\Enumerations\ModelloDichiarativo;
use Dichiarativi\Application\Enumerations\OttoPerMille;
use Dichiarativi\Application\Enumerations\StatoDichiarazione;
use Dichiarativi\Application\Enumerations\TipologiaDichiarazione;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\ExtendedClasses\ReferencedEntity;
use Telonio\Application\Entities\Studio;

/**
 * Dichiarazione di un contribuente per modello e anno d'imposta: dati del
 * frontespizio (tipo, dichiarante, intermediario, impegno alla
 * presentazione) e stato di presentazione. I dati dei quadri sono in
 * ValoreDichiarazione, uno per campo del modello.
 *
 * Una sola dichiarazione per contribuente, modello e anno (salvo le
 * versioni del 730, vedi sotto): la correttiva o l'integrativa si
 * predispone riportando in bozza quella presentata e cambiandone il tipo.
 *
 * Il modello ISA è una dichiarazione del modello "ISA" con il codice
 * dell'ISA applicato, collegata alla dichiarazione Redditi a cui è
 * allegato (una per ISA: impresa e lavoro autonomo).
 *
 * Il modello 730 ha il sostituto d'imposta che effettua il conguaglio (o
 * la casella dei dipendenti senza sostituto) e, nella dichiarazione
 * congiunta, il collegamento al 730 del coniuge sulla dichiarazione del
 * dichiarante: ognuno ha i propri quadri e il proprio prospetto di
 * liquidazione.
 *
 * Il 730 integrativo, il 730 rettificativo e la comunicazione dei dati
 * rettificati del CAF o del professionista (73C) sono dichiarazioni nuove,
 * copie del 730 a cui si riferiscono (il 730 originario, che resta com'è
 * per il confronto del prospetto di liquidazione), con il codice della
 * casella "730 integrativo" o "730 rettificativo" o la casella della
 * comunicazione.
 *
 * L'assistenza fiscale del 730 la presta il professionista del visto, il
 * CAF (con il responsabile dell'assistenza fiscale, il numero di
 * iscrizione all'albo e l'eventuale società di servizi o sede periferica)
 * o un'associazione professionale (con il professionista che firma il
 * 730-3).
 */
class Dichiarazione extends ReferencedEntity
{

    public const ORIGINE = 'Dichiarativi';

    protected int $id;
    protected Studio $studio;
    protected Soggetto $soggetto;
    protected ModelloDichiarativo $modello;
    protected int $anno;
    protected ?int $trimestre = null;
    protected ?string $isa = null;
    protected ?Dichiarazione $dichiarazioneRedditi = null;
    protected TipologiaDichiarazione $tipologia = TipologiaDichiarazione::ordinaria;
    protected StatoDichiarazione $stato = StatoDichiarazione::bozza;
    protected ?int $naturaGiuridica = null;
    protected ?Soggetto $dichiarante = null;
    protected ?CodiceCaricaIva $codiceCarica = null;
    protected ?Intermediario $intermediario = null;
    protected ?ImpegnoPresentazione $impegno = null;
    protected ?SismaDate $dataImpegno = null;
    protected bool $flagConferma = false;
    protected ?Soggetto $vistoProfessionista = null;
    protected ?Soggetto $vistoCaf = null;
    protected ?Soggetto $vistoResponsabileCaf = null;
    protected bool $esoneroVisto = false;
    protected bool $attestazionePatrimoniale = false;
    protected bool $verificaAccertamenti = false;
    protected bool $adempimentoCollaborativo = false;
    protected bool $concordatoBiennale = false;
    protected bool $omessoIsa = false;
    protected bool $revocaCpb = false;
    protected ?CanoneRai $canoneRai = null;
    protected ModalitaSaldo $modalitaSaldo = ModalitaSaldo::unicaSoluzione;
    protected ?int $numeroRate = null;
    protected ?SismaDate $dataDifferimento = null;
    protected bool $maggiorazioneUlteriore = false;
    protected ?SismaDate $dataPresentazione = null;
    protected ?string $protocollo = null;
    protected ?SismaDateTime $dataElaborazione = null;
    protected ?string $avvisi = null;
    protected ?string $annotazioni = null;
    protected ?string $calcoloIsa = null;
    protected ?string $esitoIsa = null;
    protected ?string $reportIsa = null;
    protected ?string $improntaIsa = null;
    protected ?OttoPerMille $ottoPerMille = null;
    protected ?int $finalitaStato = null;
    protected ?CinquePerMille $cinquePerMille = null;
    protected ?string $beneficiarioCinquePerMille = null;
    protected ?string $duePerMille = null;
    protected ?Soggetto $sostituto = null;
    protected bool $senzaSostituto = false;
    protected ?Dichiarazione $dichiarazioneConiuge = null;
    protected ?SismaDate $dataConsegna = null;
    protected ?Dichiarazione $dichiarazioneOriginale = null;
    protected ?int $codiceIntegrativo = null;
    protected ?int $codiceRettificativo = null;
    protected bool $comunicazioneRettificati = false;
    protected ?Soggetto $associazioneProfessionale = null;
    protected ?string $numeroAlboCaf = null;
    protected ?string $societaServiziCaf = null;
    protected ?string $sedePerifericaCaf = null;
    protected SismaDateTime $dataInserimento;

    #[\Override]
    protected function setEncryptedProperties(): void
    {

    }

    #[\Override]
    protected function setPropertyDefaultValue(): void
    {
        $this->dataInserimento = new SismaDateTime();
    }

    public function isModificabile(): bool
    {
        return $this->stato === StatoDichiarazione::bozza;
    }

    public function getAnnoModello(): int
    {
        return ModelloDichiarativo::getAnnoModello($this->anno, $this->modello);
    }

    public function getDescrizione(): string
    {
        if ($this->modello->isTrimestrale()) {
            return $this->modello->getSigla() . ' ' . $this->trimestre . '° trimestre ' . $this->anno;
        }
        if ($this->modello === ModelloDichiarativo::isa) {
            return $this->modello->getSigla() . ' ' . $this->isa . ' ' . $this->getAnnoModello() . ' (anno ' . $this->anno . ')';
        }
        $versione = match (true) {
            $this->comunicazioneRettificati => ' comunicazione dati rettificati',
            $this->codiceRettificativo !== null => ' rettificativo' . ($this->codiceIntegrativo === null ? '' : ' integrativo'),
            $this->codiceIntegrativo !== null => ' integrativo',
            default => '',
        };
        return $this->modello->getSigla() . $versione . ' ' . $this->getAnnoModello() . ' (anno ' . $this->anno . ')';
    }

    /**
     * Modello 730 integrativo con il codice 1 (maggior credito, minor debito
     * o imposta invariata): conguaglio con il 730-3 originario (righi da 171
     * a 179) invece dei righi da 161 a 164.
     */
    public function isIntegrativoImposte(): bool
    {
        return $this->codiceIntegrativo === 1;
    }

    /**
     * 730 originario del confronto del 730 integrativo con il codice 1: il
     * primo, risalendo i 730 a cui si riferisce, che non è un integrativo
     * con il codice 1 (il 730 ordinario o il suo rettificativo).
     */
    public function getOriginaleIntegrativo(): ?Dichiarazione
    {
        $originale = $this->dichiarazioneOriginale;
        while (($originale !== null) && $originale->isIntegrativoImposte()) {
            $originale = $originale->dichiarazioneOriginale;
        }
        return $originale;
    }

    public function getScadenza(): SismaDate
    {
        return $this->modello->getScadenza($this->anno, $this->trimestre);
    }

    /**
     * Riferimento dei versamenti e dei crediti registrati in Deleghe (es.
     * "iva-2025").
     */
    public function getRiferimento(): string
    {
        return mb_strtolower($this->modello->value) . '-' . $this->anno . ($this->trimestre === null ? '' : '-' . $this->trimestre);
    }

    /**
     * Visto di conformità apposto da un professionista o da un CAF.
     */
    public function hasVisto(): bool
    {
        return ($this->vistoProfessionista !== null) || ($this->vistoCaf !== null);
    }

    /**
     * @return string[]
     */
    public function getAvvisi(): array
    {
        return $this->avvisi === null ? [] : explode("\n", $this->avvisi);
    }

    /**
     * Codice dell'esonero dalla garanzia per i rimborsi (VX4 campo 7, VS
     * campo 8, TD8 campo 3 del modello IVA TR), dai dati della
     * dichiarazione; null se la garanzia non è esclusa.
     *
     * @param array<string, string> $codici codici del modello per visto con attestazione, adempimento collaborativo, ISA e concordato
     * @param bool $sottoscritta sottoscrizione dell'organo di controllo in alternativa al visto
     */
    public function getCodiceEsoneroGaranzie(array $codici, bool $sottoscritta = false): ?string
    {
        return match (true) {
            ($this->hasVisto() || $sottoscritta) && $this->attestazionePatrimoniale && isset($codici['visto']) => $codici['visto'],
            $this->adempimentoCollaborativo && isset($codici['collaborativo']) => $codici['collaborativo'],
            $this->esoneroVisto && isset($codici['isa']) => $codici['isa'],
            $this->concordatoBiennale && isset($codici['concordato']) => $codici['concordato'],
            default => null,
        };
    }
}

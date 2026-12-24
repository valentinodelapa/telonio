<?php

namespace Oneri\Application\Entities;

use Anagrafica\Application\Entities\Soggetto;
use Oneri\Application\Enumerations\MetodoPagamento;
use Oneri\Application\Enumerations\OrigineSpesa;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use Telonio\Application\Entities\Studio;

class Spesa extends BaseEntity
{

    protected int $id;
    protected Studio $studio;
    protected Soggetto $soggetto;
    protected int $anno;
    protected TipoSpesa $tipoSpesa;
    protected ?Soggetto $familiare = null;
    protected ?SismaDate $dataPagamento = null;
    protected ?string $descrizione = null;
    protected ?string $codiceFiscaleFornitore = null;
    protected ?string $numeroDocumento = null;
    protected float $importo;
    protected float $percentuale;
    protected MetodoPagamento $metodoPagamento;
    protected bool $esenteTracciabilita = false;
    protected bool $riepilogativa = false;
    protected bool $daCompletare = false;
    protected OrigineSpesa $origine;
    protected ?string $nomeFileAllegato = null;
    protected ?string $tipoMimeAllegato = null;
    protected ?FileAllegato $fileAllegato = null;
    protected ?string $note = null;
    protected SismaDateTime $dataInserimento;

    #[\Override]
    protected function setEncryptedProperties(): void
    {

    }

    #[\Override]
    protected function setPropertyDefaultValue(): void
    {
        $this->percentuale = 100.0;
        $this->metodoPagamento = MetodoPagamento::tracciabile;
        $this->origine = OrigineSpesa::manuale;
        $this->dataInserimento = new SismaDateTime();
    }

    public function getImportoACarico(): float
    {
        return round($this->importo * $this->percentuale / 100, 2);
    }

    public function isAmmessa(): bool
    {
        return ($this->tipoSpesa->tracciabile === false) || $this->esenteTracciabilita || ($this->metodoPagamento === MetodoPagamento::tracciabile);
    }

    public function haAllegato(): bool
    {
        return $this->nomeFileAllegato !== null;
    }
}

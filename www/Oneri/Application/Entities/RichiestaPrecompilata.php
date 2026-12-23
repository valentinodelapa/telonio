<?php

namespace Oneri\Application\Entities;

use Deleghe\Application\Entities\Intermediario;
use Oneri\Application\Enumerations\ModelloPrecompilata;
use Oneri\Application\Enumerations\StatoRichiesta;
use Oneri\Application\Enumerations\TipoRichiedente;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\ExtendedClasses\ReferencedEntity;
use Telonio\Application\Entities\Studio;

class RichiestaPrecompilata extends ReferencedEntity
{

    protected int $id;
    protected Studio $studio;
    protected int $anno;
    protected ModelloPrecompilata $modello;
    protected TipoRichiedente $tipoRichiedente;
    protected Intermediario $richiedente;
    protected ?Intermediario $fornitore = null;
    protected ?string $cellulare = null;
    protected ?string $email = null;
    protected StatoRichiesta $stato;
    protected ?SismaDate $dataInvio = null;
    protected ?string $protocollo = null;
    protected SismaDateTime $dataInserimento;

    #[\Override]
    protected function setEncryptedProperties(): void
    {

    }

    #[\Override]
    protected function setPropertyDefaultValue(): void
    {
        $this->modello = ModelloPrecompilata::modello730;
        $this->tipoRichiedente = TipoRichiedente::intermediario;
        $this->stato = StatoRichiesta::bozza;
        $this->dataInserimento = new SismaDateTime();
    }

    public function getFornitoreEffettivo(): Intermediario
    {
        return $this->fornitore ?? $this->richiedente;
    }

    public function isModificabile(): bool
    {
        return $this->stato === StatoRichiesta::bozza;
    }
}

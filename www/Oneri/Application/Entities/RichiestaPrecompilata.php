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

    public const CIFRE_NUMERO_PROTOCOLLO = 17;
    public const CIFRE_PROGRESSIVO_PROTOCOLLO = 6;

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

    public function getNumeroProtocollo(): ?string
    {
        return $this->parteDelProtocollo(0);
    }

    public function getProgressivoProtocollo(): ?string
    {
        return $this->parteDelProtocollo(1);
    }

    public function isAnnullabile(): bool
    {
        return ($this->stato === StatoRichiesta::inviata) && ($this->getProgressivoProtocollo() !== null);
    }

    public static function normalizzaProtocollo(string $testo): ?string
    {
        $cifre = preg_replace('/\D/', '', $testo);
        return match (strlen($cifre)) {
            self::CIFRE_NUMERO_PROTOCOLLO => $cifre,
            self::CIFRE_NUMERO_PROTOCOLLO + self::CIFRE_PROGRESSIVO_PROTOCOLLO => substr($cifre, 0, self::CIFRE_NUMERO_PROTOCOLLO) . '-' . substr($cifre, self::CIFRE_NUMERO_PROTOCOLLO),
            default => null,
        };
    }

    private function parteDelProtocollo(int $indice): ?string
    {
        $parte = explode('-', (string) $this->protocollo)[$indice] ?? '';
        return $parte === '' ? null : $parte;
    }
}

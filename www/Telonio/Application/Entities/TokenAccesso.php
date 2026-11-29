<?php

namespace Telonio\Application\Entities;

use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Security\Interfaces\Entities\AuthenticableInterface;
use SismaFramework\Security\Interfaces\Entities\RememberMeInterface;

/**
 * Token dell'accesso persistente ("ricordami") di un utente su un
 * dispositivo: il selettore è nel cookie insieme al validatore, di cui si
 * salva solo l'hash. Lo gestisce RememberMeAuthentication del framework,
 * che lo sostituisce a ogni uso.
 */
class TokenAccesso extends BaseEntity implements RememberMeInterface
{

    protected int $id;
    protected Utente $utente;
    protected string $selettore;
    protected string $hashValidatore;
    protected SismaDateTime $dataScadenza;
    protected SismaDateTime $dataCreazione;

    #[\Override]
    public function getAuthenticableInterface(): AuthenticableInterface
    {
        return $this->utente;
    }

    #[\Override]
    public function getTokenHash(): string
    {
        return $this->hashValidatore;
    }

    #[\Override]
    public function getExpirationDate(): \DateTimeInterface
    {
        return $this->dataScadenza;
    }

    #[\Override]
    protected function setEncryptedProperties(): void
    {

    }

    #[\Override]
    protected function setPropertyDefaultValue(): void
    {
        $this->dataCreazione = new SismaDateTime();
    }
}

<?php

namespace Telonio\Application\Models;

use Telonio\Application\Entities\TokenAccesso;
use Telonio\Application\Entities\Utente;
use SismaFramework\Orm\CustomTypes\SismaCollection;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\ExtendedClasses\DependentModel;
use SismaFramework\Orm\HelperClasses\Query;
use SismaFramework\Security\Interfaces\Entities\AuthenticableInterface;
use SismaFramework\Security\Interfaces\Entities\RememberMeInterface;
use SismaFramework\Security\Interfaces\Models\RememberMeModelInterface;

class TokenAccessoModel extends DependentModel implements RememberMeModelInterface
{

    #[\Override]
    protected function getEntityName(): string
    {
        return TokenAccesso::class;
    }

    #[\Override]
    protected function appendSearchCondition(Query &$query, string $searchKey, array &$bindValues, array &$bindTypes): void
    {

    }

    /**
     * Il token vale solo se l'utente e il suo studio sono ancora attivi.
     */
    #[\Override]
    public function getRememberMeInterfaceBySelector(string $selector): ?RememberMeInterface
    {
        foreach ($this->getBySelettore($selector) as $tokenAccesso) {
            $utente = $tokenAccesso->utente;
            return ($utente->attivo && $utente->studio->attivo) ? $tokenAccesso : null;
        }
        return null;
    }

    #[\Override]
    public function createRememberMeInterface(AuthenticableInterface $authenticableInterface, string $selector, string $tokenHash, SismaDateTime $expirationDate): RememberMeInterface
    {
        $tokenAccesso = new TokenAccesso($this->dataMapper);
        $tokenAccesso->utente = $authenticableInterface;
        $tokenAccesso->selettore = $selector;
        $tokenAccesso->hashValidatore = $tokenHash;
        $tokenAccesso->dataScadenza = $expirationDate;
        return $tokenAccesso;
    }

    #[\Override]
    public function getRememberMeInterfaceCollectionByAuthenticableInterface(AuthenticableInterface $authenticableInterface): SismaCollection
    {
        return $this->getByUtente($authenticableInterface);
    }

    /**
     * Revoca tutti i token dell'utente fuori da una richiesta HTTP (comandi
     * della console): nel web si usa RememberMeAuthentication::forgetAll().
     */
    public function revocaTokenUtente(Utente $utente): void
    {
        foreach ($this->getByUtente($utente) as $tokenAccesso) {
            $this->dataMapper->delete($tokenAccesso);
        }
    }
}

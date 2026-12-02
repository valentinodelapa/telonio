<?php

namespace Telonio\Application\Exceptions;

use SismaFramework\Core\Enumerations\ResponseType;
use SismaFramework\Core\HttpClasses\Response;
use SismaFramework\Core\Services\RenderService;
use SismaFramework\Core\Services\RouterService;
use SismaFramework\Security\ExtendedClasses\RedirectException;

/**
 * Sollevata dalle aree riservate quando la sessione è bloccata: le pagine
 * vengono reindirizzate allo sblocco, le chiamate fetch ricevono 423 Locked.
 */
class SessioneBloccataException extends RedirectException
{

    public function __construct(private readonly bool $richiestaFetch = false)
    {
        parent::__construct();
    }

    #[\Override]
    public function redirect(): Response
    {
        if ($this->richiestaFetch) {
            return RenderService::getInstance()->generateJson(['autenticato' => true, 'bloccato' => true], ResponseType::httpLocked);
        }
        return RouterService::getInstance()->redirect('blocco/sblocca');
    }
}

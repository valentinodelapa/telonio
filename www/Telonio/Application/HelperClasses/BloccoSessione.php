<?php

namespace Telonio\Application\HelperClasses;

use Telonio\Application\Models\PasswordModel;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Orm\HelperClasses\DataMapper;
use SismaFramework\Security\HttpClasses\SessionLock;

/**
 * Regole comuni del blocco della sessione (SessionLock di SismaFramework),
 * condivise dalle aree riservate (SuiteController) e da BloccoController.
 */
class BloccoSessione
{

    /**
     * Durata massima del blocco: la patina tiene viva la sessione bloccata
     * con richieste periodiche, ma oltre questo limite la sessione viene
     * chiusa e per rientrare serve di nuovo l'accesso.
     */
    public const DURATA_MASSIMA_SECONDI = 8 * 3600;

    /**
     * Indirizzo da riaprire dopo lo sblocco dalla pagina intera.
     */
    public const SESSIONE_RITORNO = 'bloccoRitorno';

    /**
     * Il token dell'accesso persistente del dispositivo è stato revocato al
     * blocco a mano: allo sblocco ne viene emesso uno nuovo.
     */
    public const SESSIONE_RICORDATO = 'bloccoRicordato';

    /**
     * Intestazione inviata dalle chiamate fetch della suite.
     */
    public const INTESTAZIONE_FETCH = 'fetch';

    public static function crea(Request $request, DataMapper $dataMapper): SessionLock
    {
        $bloccoSessione = new SessionLock($request);
        $bloccoSessione->setPasswordModelInterface(new PasswordModel($dataMapper));
        return $bloccoSessione;
    }

    /**
     * Le chiamate fetch ricevono JSON (423 con la sessione bloccata), le
     * pagine il reindirizzamento allo sblocco.
     */
    public static function isRichiestaFetch(Request $request): bool
    {
        return (($request->server['HTTP_X_REQUESTED_WITH'] ?? '') === self::INTESTAZIONE_FETCH)
                || str_contains($request->server['HTTP_ACCEPT'] ?? '', 'application/json');
    }

    /**
     * Percorso interno da riaprire dopo lo sblocco: solo percorsi relativi
     * alla radice del sito, mai indirizzi esterni (open redirect).
     */
    public static function percorsoInterno(mixed $percorso): string
    {
        if (is_string($percorso)
                && str_starts_with($percorso, '/')
                && (str_starts_with($percorso, '//') === false)
                && (str_contains($percorso, '\\') === false)
                && (preg_match('/[\x00-\x1F\x7F]/', $percorso) === 0)
                && (str_starts_with($percorso, '/blocco/') === false)) {
            return $percorso;
        }
        return '/home/index';
    }
}

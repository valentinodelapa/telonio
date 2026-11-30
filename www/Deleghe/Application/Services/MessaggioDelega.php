<?php

namespace Deleghe\Application\Services;

use Anagrafica\Application\Entities\Soggetto;
use Deleghe\Application\Entities\Delega;

/**
 * Oggetto e testo del messaggio con cui la delega si invia al cliente:
 * modelli con i segnaposto tra parentesi graffe, compilati per ogni delega
 * (invio singolo e invio massivo dall'elenco delle deleghe).
 */
class MessaggioDelega
{

    public const MODELLO_OGGETTO = 'Modello F24 in scadenza il {scadenza} - {nominativo}';
    public const MODELLO_TESTO = "Gentile {nome},\n\nin allegato trova il modello F24 da versare entro il {scadenza}, per un importo di € {importo}.\n\n"
            . "Può pagarlo con l'home banking o presso banca, ufficio postale o agente della riscossione. Le chiediamo di inviarci la quietanza del pagamento.\n\n"
            . "Cordiali saluti\n{studio}\n";

    /**
     * @return array<string, string> segnaposto => descrizione
     */
    public static function getSegnaposto(): array
    {
        return [
            'nome' => 'nome e cognome del cliente (la denominazione per società ed enti)',
            'nominativo' => 'nominativo come in anagrafica',
            'scadenza' => 'data di versamento',
            'importo' => 'saldo da versare',
            'studio' => 'denominazione dello studio',
        ];
    }

    /**
     * @return string[] segnaposto del modello che non esistono
     */
    public static function getSegnapostoSconosciuti(string $modello): array
    {
        preg_match_all('/\{([^{}\s]+)\}/u', $modello, $trovati);
        return array_values(array_unique(array_diff($trovati[1], array_keys(self::getSegnaposto()))));
    }

    public static function compila(string $modello, Delega $delega, Soggetto $soggetto, string $studio, int $saldo): string
    {
        return strtr($modello, [
            '{nome}' => self::getNomeSaluto($soggetto),
            '{nominativo}' => $soggetto->nominativo,
            '{scadenza}' => $delega->scadenza->format('d/m/Y'),
            '{importo}' => EsitoControllo::euro($saldo),
            '{studio}' => $studio,
        ]);
    }

    /**
     * Nome nel saluto: nome e cognome con le iniziali maiuscole per le
     * persone fisiche (l'anagrafica li conserva in maiuscolo), la
     * denominazione per gli altri soggetti.
     */
    public static function getNomeSaluto(Soggetto $soggetto): string
    {
        if ($soggetto->isPersonaFisica() && ($soggetto->cognome !== null)) {
            return mb_convert_case(trim($soggetto->nome . ' ' . $soggetto->cognome), MB_CASE_TITLE, 'UTF-8');
        }
        return $soggetto->nominativo;
    }
}

<?php

namespace Oneri\Application\Services;

use Deleghe\Application\Services\MessaggioDelega;
use Oneri\Application\Entities\RaccoltaDocumenti;

class MessaggioRaccolta
{

    public const MODELLO_OGGETTO = 'Documenti da consegnare per la dichiarazione {dichiarazione} - {nominativo}';
    public const MODELLO_TESTO = "Gentile {nome},\n\nper preparare la dichiarazione dei redditi {dichiarazione} (anno d'imposta {anno}) le chiediamo di consegnarci{termine}, se presenti, i documenti seguenti:\n\n{elenco}\n\n"
            . "Per le spese sanitarie e le altre spese con obbligo di tracciabilità ci consegni anche la prova del pagamento con mezzi tracciabili (ricevuta del POS, estratto conto, bonifico).\n\n"
            . "Può rispondere a questo messaggio allegando i documenti, anche fotografati purché leggibili, oppure portarli in studio.\n\n"
            . "Cordiali saluti\n{studio}\n";

    public static function getOggetto(RaccoltaDocumenti $raccolta): string
    {
        return mb_substr(self::compila(self::MODELLO_OGGETTO, $raccolta, [], ''), 0, 255);
    }

    public static function getTesto(RaccoltaDocumenti $raccolta, array $documenti, string $studio): string
    {
        return self::compila(self::MODELLO_TESTO, $raccolta, $documenti, $studio);
    }

    private static function compila(string $modello, RaccoltaDocumenti $raccolta, array $documenti, string $studio): string
    {
        return strtr($modello, [
            '{nome}' => MessaggioDelega::getNomeSaluto($raccolta->soggetto),
            '{nominativo}' => $raccolta->soggetto->nominativo,
            '{anno}' => (string) $raccolta->anno,
            '{dichiarazione}' => (string) ($raccolta->anno + 1),
            '{termine}' => $raccolta->termineConsegna === null ? '' : ' entro il ' . $raccolta->termineConsegna->format('d/m/Y'),
            '{elenco}' => self::elenco($raccolta, $documenti),
            '{studio}' => $studio,
        ]);
    }

    private static function elenco(RaccoltaDocumenti $raccolta, array $documenti): string
    {
        $righe = array_map(fn($documento) => '- ' . $documento->descrizione, $documenti);
        $elenco = implode("\n", $righe);
        return $raccolta->note === null ? $elenco : $elenco . "\n\n" . $raccolta->note;
    }
}

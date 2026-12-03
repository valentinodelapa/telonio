<?php

namespace Telonio\Application\HelperClasses;

/**
 * Indirizzo versionato di un foglio di stile o di uno script dei moduli.
 *
 * Il framework serve le risorse statiche con Cache-Control max-age senza
 * Last-Modified né ETag, quindi il browser non chiede al server se sono
 * cambiate: con la data di modifica del file nell'indirizzo, a ogni modifica
 * (e a ogni aggiornamento dell'installazione) il browser scarica il file nuovo.
 * Il file si cerca nelle Assets dei moduli nell'ordine di MODULE_FOLDERS, come
 * fa il framework quando lo serve.
 *
 * Uso in una vista: <link rel="stylesheet" href="<?= Html::e(Risorsa::url('/css/suite.css')) ?>">
 */
class Risorsa
{

    public static function url(string $percorso, ?string $radice = null, ?array $moduli = null): string
    {
        $file = self::trova($percorso, $radice ?? \Config\ROOT_PATH, $moduli ?? \Config\MODULE_FOLDERS);
        return $file === null ? $percorso : $percorso . '?v=' . filemtime($file);
    }

    private static function trova(string $percorso, string $radice, array $moduli): ?string
    {
        $relativo = str_replace('/', DIRECTORY_SEPARATOR, ltrim($percorso, '/'));
        foreach ($moduli as $modulo) {
            $file = $radice . $modulo . DIRECTORY_SEPARATOR . \Config\APPLICATION_ASSETS_PATH . $relativo;
            if (is_file($file)) {
                return $file;
            }
        }
        return null;
    }
}

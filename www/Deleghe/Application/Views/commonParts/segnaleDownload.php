<?php

/**
 * Cookie leggibile dalla pagina con il valore casuale del campo
 * segnaleDownload del form: la pagina, che resta aperta durante il
 * download o la stampa in un'altra scheda, si ricarica quando lo riceve
 * per mostrare il nuovo stato delle deleghe.
 */
if (isset($segnaleDownload) && (preg_match('/^[a-z0-9]{4,32}$/', $segnaleDownload) === 1)) {
    setcookie('segnaleDownload', $segnaleDownload, ['path' => '/', 'samesite' => 'Lax']);
}

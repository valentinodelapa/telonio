<?php

use Oneri\Application\BaseClasses\OneriController;

$disposizione = in_array($tipoMime, OneriController::TIPI_ALLEGATO, true) ? 'inline' : 'attachment';
header('Content-Type: ' . $tipoMime);
header('Content-Disposition: ' . $disposizione . '; filename="' . str_replace('"', '', basename((string) $nomeFile)) . '"');
header('Content-Length: ' . strlen($contenuto));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
echo $contenuto;

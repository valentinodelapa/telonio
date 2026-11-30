<?php

/**
 * File da scaricare: PDF della delega (PdfF24) o archivio ZIP delle deleghe
 * selezionate nell'elenco ($tipoContenuto). Il cookie segnaleDownload
 * avvisa la pagina del form che il download è partito (suite.js, form con
 * data-ricarica-dopo-download).
 */
require __DIR__ . '/../commonParts/segnaleDownload.php';
header('Content-Type: ' . ($tipoContenuto ?? 'application/pdf'));
header('Content-Disposition: attachment; filename="' . str_replace(['"', "\r", "\n"], '', basename($nomeFile)) . '"');
header('Content-Length: ' . strlen($contenuto));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
echo $contenuto;

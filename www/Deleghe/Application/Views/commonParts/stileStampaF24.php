<?php

use Deleghe\Application\Services\Stampa\ModuloUfficialeF24;

/**
 * Stile delle pagine di stampa dei modelli F24 (pagineF24.php): pagine A4
 * senza margini, comandi, avvisi e intestazioni visibili solo a schermo.
 */
$angoloFiligrana = rad2deg(atan2(ModuloUfficialeF24::ALTEZZA, ModuloUfficialeF24::LARGHEZZA));
?>
<style>
    @page { size: A4; margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #e9ecef; font-family: Arial, Helvetica, sans-serif; }
    .pagina { position: relative; width: <?= ModuloUfficialeF24::LARGHEZZA ?>pt; height: <?= ModuloUfficialeF24::ALTEZZA ?>pt; margin: 12pt auto; background: #fff; box-shadow: 0 2px 8px rgba(0, 0, 0, .25); overflow: hidden; page-break-after: always; }
    .pagina:last-child { page-break-after: auto; }
    .pagina > img { position: absolute; inset: 0; width: 100%; height: 100%; }
    .pagina > div { position: absolute; white-space: nowrap; overflow: hidden; color: #000; }
    .celle { font-family: "Courier New", Courier, "Liberation Mono", monospace; font-weight: bold; }
    .importo { font-family: "Courier New", Courier, "Liberation Mono", monospace; font-weight: bold; text-align: right; }
    .testo { font-weight: bold; text-overflow: ellipsis; }
    .pagina > .filigrana { left: 50%; top: 50%; transform: translate(-50%, -50%) rotate(-<?= sprintf('%.2f', $angoloFiligrana) ?>deg); font: bold 38pt Arial, Helvetica, sans-serif; color: transparent; -webkit-text-stroke: 1pt #dc3545; overflow: visible; z-index: 1; pointer-events: none; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .comandi { max-width: <?= ModuloUfficialeF24::LARGHEZZA ?>pt; margin: 12pt auto 0; display: flex; flex-wrap: wrap; gap: 8pt; align-items: center; font-size: 10pt; }
    .comandi a, .comandi button { font: inherit; padding: 4pt 10pt; border: 1px solid #6c757d; border-radius: 4pt; background: #fff; color: #212529; text-decoration: none; cursor: pointer; }
    .comandi .primario { background: #0d6efd; border-color: #0d6efd; color: #fff; }
    .avvisi { max-width: <?= ModuloUfficialeF24::LARGHEZZA ?>pt; margin: 8pt auto 0; border: 1px solid #dc3545; background: #f8d7da; color: #842029; padding: 6pt 8pt; font-size: 9pt; border-radius: 4pt; }
    .avvisi.giallo { border-color: #ffc107; background: #fff3cd; color: #664d03; }
    .avvisi.verde { border-color: #198754; background: #d1e7dd; color: #0f5132; }
    .intestazione { max-width: <?= ModuloUfficialeF24::LARGHEZZA ?>pt; margin: 24pt auto 0; font-size: 11pt; font-weight: bold; border-bottom: 1px solid #6c757d; padding-bottom: 2pt; }
    @media print {
        body { background: none; }
        .comandi, .avvisi, .intestazione { display: none; }
        .pagina { margin: 0; box-shadow: none; }
    }
</style>

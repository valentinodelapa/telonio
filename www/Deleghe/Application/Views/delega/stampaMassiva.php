<?php

use Telonio\Application\HelperClasses\Html;
use Deleghe\Application\Enumerations\StatoDelega;

/**
 * Modelli F24 ufficiali compilati di tutte le deleghe selezionate
 * nell'elenco, una dopo l'altra nell'ordine dell'elenco ($fogli), da
 * stampare in una volta. Intestazioni, riepilogo e avvisi si vedono solo a
 * schermo; le deleghe in bozza hanno la filigrana.
 */
require __DIR__ . '/../commonParts/segnaleDownload.php';
$numeroPagine = array_sum(array_map(fn(array $foglio): int => count($foglio['pagine']), $fogli));
$bozze = array_filter($fogli, fn(array $foglio): bool => $foglio['delega']->stato === StatoDelega::bozza);
?>
<!DOCTYPE html>
<html lang="it">
    <head>
        <meta charset="utf-8">
        <title>Deleghe F24 - stampa di <?= count($fogli) ?> deleghe</title>
        <?php require __DIR__ . '/../commonParts/stileStampaF24.php'; ?>
    </head>
    <body>
        <div class="comandi">
            <?php if (count($fogli) > 0): ?>
                <button type="button" class="primario" onclick="window.print()">Stampa</button>
                <span><?= count($fogli) ?> deleghe · <?= $numeroPagine ?> pagine · stampare in A4 senza margini, scala 100%</span>
            <?php endif; ?>
            <a href="/delega/elenco">Elenco delle deleghe</a>
        </div>
        <?php if ($errore !== null): ?>
            <div class="avvisi"><?= Html::e($errore) ?></div>
        <?php endif; ?>
        <?php if ($riepilogo !== null): ?>
            <div class="avvisi <?= count($bozze) > 0 ? 'giallo' : 'verde' ?>"><?= Html::e($riepilogo) ?></div>
        <?php endif; ?>
        <?php if (count($bozze) > 0): ?>
            <div class="avvisi giallo"><strong>Deleghe in bozza:</strong> le loro pagine hanno la filigrana e non valgono per il pagamento.</div>
        <?php endif; ?>

        <?php foreach ($fogli as ['delega' => $delega, 'esito' => $esito, 'pagine' => $pagine, 'numeroModelli' => $numeroModelli]): ?>
            <?php $filigrana = $delega->stato === StatoDelega::bozza; ?>
            <div class="intestazione"><?= Html::e($delega->soggetto->nominativo) ?> · <?= Html::data($delega->scadenza) ?> · <?= Html::e($delega->modello->getLabel()) ?><?= $numeroModelli > 1 ? ' · ' . $numeroModelli . ' modelli' : '' ?> · <?= Html::e($delega->stato->getLabel()) ?></div>
            <?php if (count($esito->errori) > 0): ?>
                <div class="avvisi"><strong>Delega con errori:</strong> <?= Html::e(implode(' · ', $esito->errori)) ?></div>
            <?php endif; ?>
            <?php if (count($esito->avvisi) > 0): ?>
                <div class="avvisi giallo"><?= Html::e(implode(' · ', $esito->avvisi)) ?></div>
            <?php endif; ?>
            <?php require __DIR__ . '/../commonParts/pagineF24.php'; ?>
        <?php endforeach; ?>
    </body>
</html>

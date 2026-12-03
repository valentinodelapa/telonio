<?php

use Telonio\Application\HelperClasses\Html;
use Deleghe\Application\Enumerations\ModelloF24;
use Deleghe\Application\Enumerations\StatoDelega;

/**
 * Modelli F24 ufficiali compilati della delega (pagineF24.php), una pagina
 * A4 per copia, da stampare senza margini o salvare in PDF. La delega in
 * bozza ha la filigrana.
 */
$filigrana = $delega->stato === StatoDelega::bozza;
require __DIR__ . '/../commonParts/segnaleDownload.php';
?>
<!DOCTYPE html>
<html lang="it">
    <head>
        <meta charset="utf-8">
        <title>F24 <?= Html::data($delega->scadenza) ?> - <?= Html::e($soggetto->nominativo) ?></title>
        <?php require __DIR__ . '/../commonParts/stileStampaF24.php'; ?>
    </head>
    <body>
        <div class="comandi">
            <button type="button" class="primario" onclick="window.print()">Stampa</button>
            <a href="/delega/pdf/delega/<?= Html::e($delega->id) ?><?= $copie ? '/copie/1' : '' ?>">Scarica PDF</a>
            <?php if ($delega->modello === ModelloF24::semplificato): ?>
                <span>Copia per il soggetto in alto, copia per la banca in basso</span>
            <?php elseif ($copie): ?>
                <a href="/delega/stampa/delega/<?= Html::e($delega->id) ?>">Solo copia per il contribuente</a>
            <?php else: ?>
                <a href="/delega/stampa/delega/<?= Html::e($delega->id) ?>/copie/1">Tutte le copie (banca e contribuente)</a>
            <?php endif; ?>
            <span><?= Html::e($delega->modello->getLabel()) ?><?= $numeroModelli > 1 ? ' · ' . $numeroModelli . ' modelli' : '' ?> · stampare in A4 senza margini, scala 100%</span>
        </div>
        <?php if ($filigrana): ?>
            <div class="avvisi giallo"><strong>Delega in bozza:</strong> la stampa ha la filigrana e non vale per il pagamento. Conferma la delega per stamparla senza.</div>
        <?php endif; ?>
        <?php if (count($esito->errori) > 0): ?>
            <div class="avvisi"><strong>Delega con errori:</strong> <?= Html::e(implode(' · ', $esito->errori)) ?></div>
        <?php endif; ?>
        <?php if (count($esito->avvisi) > 0): ?>
            <div class="avvisi giallo"><?= Html::e(implode(' · ', $esito->avvisi)) ?></div>
        <?php endif; ?>

        <?php require __DIR__ . '/../commonParts/pagineF24.php'; ?>
    </body>
</html>

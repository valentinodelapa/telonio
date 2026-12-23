<?php

use Telonio\Application\HelperClasses\Html;

?>
<!DOCTYPE html>
<html lang="it">
    <head>
        <meta charset="utf-8">
        <title><?= Html::e($pageTitle) ?></title>
        <style>
            @page { size: A4; margin: 18mm; }
            body { font-family: Arial, Helvetica, sans-serif; font-size: 10.5pt; color: #000; margin: 0; }
            h1 { font-size: 14pt; margin: 0 0 4mm; }
            .intestazione { display: flex; justify-content: space-between; border-bottom: 1px solid #000; padding-bottom: 2mm; margin-bottom: 6mm; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #999; padding: 2mm; vertical-align: top; text-align: left; }
            th { background: #eee; }
            .casella { width: 12mm; }
            @media screen { body { max-width: 190mm; margin: 8mm auto; } .stampa { margin-bottom: 4mm; } }
            @media print { .stampa { display: none; } }
        </style>
    </head>
    <body>
        <div class="stampa"><button onclick="window.print()"><?= Html::e($azioni['stampa']) ?></button></div>
        <div class="intestazione">
            <strong><?= Html::e($studio->denominazione) ?></strong>
            <span><?= Html::e($soggetto->nominativo) ?> · <?= Html::e($soggetto->codiceFiscale) ?></span>
        </div>
        <h1><?= Html::e($pageTitle) ?></h1>
        <p><?= Html::e(sprintf($introduzione, $anno)) ?></p>
        <?php if ($raccolta->termineConsegna !== null): ?><p><strong><?= Html::e($campi['termineConsegna']) ?>: <?= Html::data($raccolta->termineConsegna) ?></strong></p><?php endif; ?>
        <table>
            <thead><tr><th class="casella"></th><th><?= Html::e($campi['descrizione']) ?></th></tr></thead>
            <tbody>
                <?php foreach ($documenti as $documento): ?>
                    <tr><td class="casella">&#9744;</td><td><?= Html::e($documento->descrizione) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p><?= Html::e($chiusura) ?></p>
        <?php if ($raccolta->note !== null): ?><p><?= Html::e($raccolta->note) ?></p><?php endif; ?>
    </body>
</html>

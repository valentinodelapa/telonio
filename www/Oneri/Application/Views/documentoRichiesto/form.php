<?php

use Telonio\Application\HelperClasses\Campo;
use Telonio\Application\HelperClasses\Html;
use Telonio\Application\HelperClasses\Layout;

$urlAnnulla = '/raccolta-documenti/show/soggetto/' . $soggetto->id . '/anno/' . $anno;
$campoCsrf = '<input type="hidden" name="' . Html::e(\Config\CSRF_TOKEN_KEY) . '" value="' . Html::e($csrfToken) . '">';

require Layout::percorso('header');
?>
<h1 class="h3 mb-1"><?= Html::e($pageTitle) ?></h1>
<p class="text-body-secondary"><?= Html::e($soggetto->nominativo) ?> · <?= Html::e($anno) ?></p>
<p class="small text-body-secondary"><?= Html::e($aiuto) ?></p>

<form method="post" novalidate>
    <?php require __DIR__ . '/../commonParts/campiNascosti.php'; ?>
    <div class="card shadow-sm">
        <div class="card-body row g-3">
            <?= Campo::selezione('tipoSpesa', $campi['tipoSpesa'], $formEntity, $errors, $tipiSpesa, ['colonna' => 'col-md-8', 'vuota' => $nessuno]) ?>
            <?= Campo::selezione('familiare', $campi['familiare'], $formEntity, $errors, $familiari, ['colonna' => 'col-md-4', 'vuota' => $contribuenteStesso]) ?>
            <?= Campo::testo('descrizione', $campi['descrizione'], $formEntity, $errors, ['colonna' => 'col-12', 'attributi' => 'maxlength="150"']) ?>
            <?= Campo::selezioneEnum('stato', $campi['stato'], $formEntity, $errors, $stati, ['richiesto' => true, 'colonna' => 'col-md-4']) ?>
            <?= Campo::data('dataConsegna', $campi['dataConsegna'], $formEntity, $errors, ['colonna' => 'col-md-4']) ?>
        </div>
    </div>
    <?php require __DIR__ . '/../commonParts/pulsantiForm.php'; ?>
</form>
<?php if (isset($documento->id)): ?>
    <form method="post" action="/documento-richiesto/delete/documento/<?= Html::e($documento->id) ?>" class="mt-3" data-conferma="<?= Html::e($confermaElimina) ?>"><?= $campoCsrf ?><button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i><?= Html::e($azioni['elimina']) ?></button></form>
<?php endif; ?>
<?php require Layout::percorso('footer'); ?>

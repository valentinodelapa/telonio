<?php

use Telonio\Application\HelperClasses\Campo;
use Telonio\Application\HelperClasses\Html;
use Telonio\Application\HelperClasses\Layout;

$urlAnnulla = '/contribuente-oneri/show/soggetto/' . $soggetto->id . '/anno/' . $anno;
$campoCsrf = '<input type="hidden" name="' . Html::e(\Config\CSRF_TOKEN_KEY) . '" value="' . Html::e($csrfToken) . '">';
$conAnteprima = isset($spesa->id) && $spesa->haAllegato();
$urlAnteprima = $conAnteprima ? '/spesa/anteprima/spesa/' . $spesa->id : '';

require Layout::percorso('header');
?>
<h1 class="h3 mb-1"><?= Html::e($pageTitle) ?></h1>
<p class="text-body-secondary"><?= Html::e($soggetto->nominativo) ?></p>
<p class="small text-body-secondary"><?= Html::e($aiuto) ?></p>
<?php if ($spesa->daCompletare): ?><div class="alert alert-info small"><i class="bi bi-hourglass-split me-1"></i><?= Html::e($avvisoDaCompletare) ?></div><?php endif; ?>

<div class="row g-3">
<div class="<?= $conAnteprima ? 'col-xl-7' : 'col-12' ?>">
<form method="post" enctype="multipart/form-data" novalidate>
    <?php require __DIR__ . '/../commonParts/campiNascosti.php'; ?>
    <div class="card shadow-sm">
        <div class="card-body row g-3">
            <?= Campo::selezione('tipoSpesa', $campi['tipoSpesa'], $formEntity, $errors, $tipiSpesa, ['richiesto' => true, 'colonna' => 'col-12', 'vuota' => $selezionare]) ?>
            <?= Campo::selezione('familiare', $campi['familiare'], $formEntity, $errors, $familiari, ['colonna' => 'col-md-6', 'vuota' => $contribuenteStesso]) ?>
            <?= Campo::testo('importo', $campi['importo'], $formEntity, $errors, ['richiesto' => true, 'colonna' => 'col-md-3', 'attributi' => 'inputmode="decimal"']) ?>
            <?= Campo::testo('percentuale', $campi['percentuale'], $formEntity, $errors, ['richiesto' => true, 'colonna' => 'col-md-3', 'attributi' => 'inputmode="decimal"']) ?>
            <?= Campo::data('dataPagamento', $campi['dataPagamento'], $formEntity, $errors, ['colonna' => 'col-md-3']) ?>
            <?= Campo::selezioneEnum('metodoPagamento', $campi['metodoPagamento'], $formEntity, $errors, $metodiPagamento, ['richiesto' => true, 'colonna' => 'col-md-3']) ?>
            <?= Campo::testo('numeroDocumento', $campi['numeroDocumento'], $formEntity, $errors, ['colonna' => 'col-md-3', 'attributi' => 'maxlength="30"']) ?>
            <?= Campo::testo('codiceFiscaleFornitore', $campi['codiceFiscaleFornitore'], $formEntity, $errors, ['colonna' => 'col-md-3', 'attributi' => 'maxlength="16" style="text-transform: uppercase"']) ?>
            <?= Campo::testo('descrizione', $campi['descrizione'], $formEntity, $errors, ['colonna' => 'col-12', 'attributi' => 'maxlength="150"']) ?>
            <?= Campo::spunta('riepilogativa', $campi['riepilogativa'], $formEntity, $errors, ['colonna' => 'col-md-6']) ?>
            <?= Campo::spunta('esenteTracciabilita', $campi['esenteTracciabilita'], $formEntity, $errors, ['colonna' => 'col-md-6']) ?>
            <div class="col-md-6">
                <label for="allegato" class="form-label"><?= Html::e($campi['allegato']) ?></label>
                <input type="file" class="form-control" id="allegato" name="allegato" accept="application/pdf,image/jpeg,image/png">
                <?php if ($spesa->haAllegato()): ?><div class="form-text"><a href="/spesa/scarica/spesa/<?= Html::e($spesa->id) ?>"><i class="bi bi-paperclip"></i> <?= Html::e($spesa->nomeFileAllegato) ?></a> · <?= Html::e($sostituisciAllegato) ?></div><?php endif; ?>
            </div>
            <?= Campo::testo('note', $campi['note'], $formEntity, $errors, ['colonna' => 'col-md-6', 'attributi' => 'maxlength="255"']) ?>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2 mt-4">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i><?= Html::e($azioni['salva']) ?></button>
        <?php if (isset($spesa->id) === false): ?><button type="submit" name="salvaENuova" value="1" class="btn btn-outline-primary"><?= Html::e($azioni['salvaENuova']) ?></button><?php endif; ?>
        <a href="<?= Html::e($urlAnnulla) ?>" class="btn btn-outline-secondary"><?= Html::e($azioni['annulla']) ?></a>
        <span class="ms-auto small text-body-secondary"><?= Html::e($campiObbligatori) ?></span>
    </div>
</form>
<?php if (isset($spesa->id)): ?>
    <form method="post" action="/spesa/delete/spesa/<?= Html::e($spesa->id) ?>" class="mt-3" data-conferma="<?= Html::e($confermaElimina) ?>"><?= $campoCsrf ?><button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i><?= Html::e($azioni['elimina']) ?></button></form>
<?php endif; ?>
</div>
<?php if ($conAnteprima): ?>
    <div class="col-xl-5">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white small d-flex align-items-center gap-2">
                <i class="bi bi-file-earmark-text text-primary"></i><span class="text-truncate me-auto"><?= Html::e($spesa->nomeFileAllegato) ?></span>
                <a href="<?= Html::e($urlAnteprima) ?>" target="_blank" rel="noopener" title="<?= Html::e($apriInNuovaScheda) ?>"><i class="bi bi-box-arrow-up-right"></i></a>
            </div>
            <?php if (str_starts_with((string) $spesa->tipoMimeAllegato, 'image/')): ?>
                <img src="<?= Html::e($urlAnteprima) ?>" class="img-fluid" alt="<?= Html::e($spesa->nomeFileAllegato) ?>">
            <?php else: ?>
                <iframe src="<?= Html::e($urlAnteprima) ?>" title="<?= Html::e($spesa->nomeFileAllegato) ?>" class="w-100 border-0" style="min-height: 75vh"></iframe>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
</div>
<?php require Layout::percorso('footer'); ?>

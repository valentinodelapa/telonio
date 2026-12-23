<?php

use Telonio\Application\HelperClasses\Campo;
use Telonio\Application\HelperClasses\Html;
use Telonio\Application\HelperClasses\Layout;

$urlAnnulla = '/contribuente-oneri/show/soggetto/' . $soggetto->id . '/anno/' . $anno;
$campoCsrf = '<input type="hidden" name="' . Html::e(\Config\CSRF_TOKEN_KEY) . '" value="' . Html::e($csrfToken) . '">';

require Layout::percorso('header');
?>
<h1 class="h3 mb-1"><?= Html::e($pageTitle) ?></h1>
<p class="text-body-secondary"><?= Html::e($soggetto->nominativo) ?></p>
<p class="small text-body-secondary"><?= Html::e($aiuto) ?></p>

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
<?php require Layout::percorso('footer'); ?>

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
            <?= Campo::testo('numero', $campi['numeroDelega'], $formEntity, $errors, ['richiesto' => true, 'colonna' => 'col-md-3', 'attributi' => 'maxlength="16"']) ?>
            <?= Campo::data('dataConferimento', $campi['dataConferimento'], $formEntity, $errors, ['richiesto' => true, 'colonna' => 'col-md-3']) ?>
            <?= Campo::selezioneEnum('tipoFirma', $campi['tipoFirma'], $formEntity, $errors, $tipiFirma, ['richiesto' => true, 'colonna' => 'col-md-6']) ?>
            <?= Campo::selezione('documentoIdentita', $campi['documentoIdentita'], $formEntity, $errors, $documenti, ['colonna' => 'col-md-6', 'vuota' => $nessuno]) ?>
            <div class="col-md-6">
                <label for="pdf" class="form-label"><?= Html::e($campi['pdfDelega']) ?> *</label>
                <input type="file" class="form-control" id="pdf" name="pdf" accept="application/pdf">
                <?php if ($delega->fileAllegato !== null): ?><div class="form-text"><a href="/delega-precompilata/scarica/delega/<?= Html::e($delega->id) ?>"><i class="bi bi-paperclip"></i> <?= Html::e($delega->nomeFile) ?></a> · <?= Html::e($campi['impronta']) ?> <span class="font-monospace"><?= Html::e(substr((string) $delega->impronta, 0, 16)) ?>…</span></div><?php endif; ?>
            </div>
            <?= Campo::testo('note', $campi['note'], $formEntity, $errors, ['colonna' => 'col-12', 'attributi' => 'maxlength="255"']) ?>
            <?php if (count($documenti) === 0): ?><div class="col-12 small text-body-secondary"><?= Html::e($nessunDocumento) ?> <a href="/soggetto/show/soggetto/<?= Html::e($soggetto->id) ?>"><?= Html::e($schedaAnagrafica) ?></a></div><?php endif; ?>
        </div>
    </div>
    <?php require __DIR__ . '/../commonParts/pulsantiForm.php'; ?>
</form>
<?php if (isset($delega->id)): ?>
    <form method="post" action="/delega-precompilata/delete/delega/<?= Html::e($delega->id) ?>/anno/<?= Html::e($anno) ?>" class="mt-3" data-conferma="<?= Html::e($confermaElimina) ?>"><?= $campoCsrf ?><button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i><?= Html::e($azioni['elimina']) ?></button></form>
<?php endif; ?>
<?php require Layout::percorso('footer'); ?>

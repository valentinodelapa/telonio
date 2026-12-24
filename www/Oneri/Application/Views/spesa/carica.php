<?php

use Oneri\Application\BaseClasses\OneriController;
use Telonio\Application\HelperClasses\Html;
use Telonio\Application\HelperClasses\Layout;
use Telonio\Application\HelperClasses\Risorsa;

$urlContribuente = '/contribuente-oneri/show/soggetto/' . $soggetto->id . '/anno/' . $anno;

require Layout::percorso('header');
?>
<h1 class="h3 mb-1"><i class="bi bi-cloud-arrow-up me-2 text-primary"></i><?= Html::e($pageTitle) ?></h1>
<p class="text-body-secondary"><?= Html::e($soggetto->nominativo) ?></p>
<p class="small text-body-secondary"><?= Html::e($aiuto) ?></p>

<?php if (count($erroriCaricamento) > 0): ?>
    <div class="alert alert-warning"><ul class="mb-0"><?php foreach ($erroriCaricamento as $errore): ?><li><?= Html::e($errore) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" id="carica-documenti" data-url-ritorno="<?= Html::e($urlContribuente) ?>" data-dimensione-massima="<?= Html::e(OneriController::DIMENSIONE_MASSIMA_ALLEGATO) ?>" data-messaggio-troppo-grande="<?= Html::e($fileTroppoGrande) ?>" data-messaggio-non-riuscito="<?= Html::e($caricamentoNonRiuscito) ?>" novalidate>
    <input type="hidden" name="<?= Html::e(\Config\CSRF_TOKEN_KEY) ?>" value="<?= Html::e($csrfToken) ?>">
    <div class="card shadow-sm">
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label for="tipoSpesa" class="form-label"><?= Html::e($campi['tipoSpesa']) ?> *</label>
                <select class="form-select" id="tipoSpesa" name="tipoSpesa" required>
                    <option value=""><?= Html::e($selezionare) ?></option>
                    <?php foreach ($tipiSpesa as $idTipo => $etichetta): ?><option value="<?= Html::e($idTipo) ?>"><?= Html::e($etichetta) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label for="familiare" class="form-label"><?= Html::e($campi['familiare']) ?></label>
                <select class="form-select" id="familiare" name="familiare">
                    <option value=""><?= Html::e($contribuenteStesso) ?></option>
                    <?php foreach ($familiari as $idFamiliare => $etichetta): ?><option value="<?= Html::e($idFamiliare) ?>"><?= Html::e($etichetta) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <label for="allegati" class="form-label"><?= Html::e($campoFile) ?> *</label>
                <input type="file" class="form-control" id="allegati" name="allegati[]" accept="application/pdf,image/jpeg,image/png" multiple required>
                <div class="form-text"><?= Html::e($aiutoFile) ?></div>
            </div>
        </div>
        <div class="card-body border-top d-none" data-avanzamento>
            <div class="progress mb-2" role="progressbar" aria-label="<?= Html::e($caricamentoInCorso) ?>"><div class="progress-bar" style="width: 0%"></div></div>
            <ul class="list-unstyled small mb-0" data-esiti></ul>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2 mt-4">
        <button type="submit" class="btn btn-primary"><i class="bi bi-cloud-arrow-up me-1"></i><?= Html::e($azioni['carica']) ?></button>
        <a href="<?= Html::e($urlContribuente) ?>" class="btn btn-outline-secondary" data-ritorno><?= Html::e($azioni['annulla']) ?></a>
    </div>
</form>
<script src="<?= Html::e(Risorsa::url('/javascript/oneri.js')) ?>"></script>
<?php require Layout::percorso('footer'); ?>

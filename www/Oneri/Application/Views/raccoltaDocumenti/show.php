<?php

use Telonio\Application\HelperClasses\Campo;
use Telonio\Application\HelperClasses\Html;
use Telonio\Application\HelperClasses\Layout;

$id = $soggetto->id;
$urlAnnulla = '/contribuente-oneri/show/soggetto/' . $id . '/anno/' . $anno;
$campoCsrf = '<input type="hidden" name="' . Html::e(\Config\CSRF_TOKEN_KEY) . '" value="' . Html::e($csrfToken) . '">';

require Layout::percorso('header');
?>
<div class="d-flex flex-wrap align-items-start gap-3 mb-3">
    <div class="me-auto">
        <h1 class="h3 mb-1"><?= Html::e($pageTitle) ?></h1>
        <p class="text-body-secondary mb-0"><?= Html::e($soggetto->nominativo) ?> · <?= Html::e(sprintf($documentiConsegnati, $conteggio['consegnati'], $conteggio['totale'])) ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <form method="post" action="/raccolta-documenti/proponi/soggetto/<?= Html::e($id) ?>/anno/<?= Html::e($anno) ?>"><?= $campoCsrf ?><button type="submit" class="btn btn-outline-primary"><i class="bi bi-arrow-repeat me-1"></i><?= Html::e(sprintf($azioni['proponi'], $anno - 1)) ?></button></form>
        <a href="/documento-richiesto/create/soggetto/<?= Html::e($id) ?>/anno/<?= Html::e($anno) ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i><?= Html::e($azioni['nuovoDocumento']) ?></a>
        <?php if ($conteggio['aperti'] > 0): ?>
            <a href="/raccolta-documenti/invia/soggetto/<?= Html::e($id) ?>/anno/<?= Html::e($anno) ?>" class="btn btn-outline-primary"><i class="bi bi-send me-1"></i><?= Html::e($azioni['richiediAlCliente']) ?></a>
            <a href="/raccolta-documenti/stampa/soggetto/<?= Html::e($id) ?>/anno/<?= Html::e($anno) ?>" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i><?= Html::e($azioni['stampaElenco']) ?></a>
        <?php endif; ?>
    </div>
</div>
<p class="small text-body-secondary"><?= Html::e($aiuto) ?></p>

<div class="card shadow-sm mb-3">
    <?php if (count($documenti) === 0): ?>
        <div class="card-body text-center text-body-secondary py-4"><?= Html::e($nessunDocumento) ?></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm table-anagrafica align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th><?= Html::e($campi['descrizione']) ?></th>
                        <th><?= Html::e($campi['stato']) ?></th>
                        <th><?= Html::e($campi['dataConsegna']) ?></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($documenti as $documento): ?>
                        <tr>
                            <td class="small"><?= Html::e($documento->descrizione) ?></td>
                            <td>
                                <form method="post" action="/documento-richiesto/stato/documento/<?= Html::e($documento->id) ?>" class="d-flex gap-1">
                                    <?= $campoCsrf ?>
                                    <select name="stato" class="form-select form-select-sm w-auto" aria-label="<?= Html::e($campi['stato']) ?>" onchange="this.form.submit()">
                                        <?php foreach ($stati as $stato): ?><option value="<?= Html::e($stato->value) ?>" <?= $stato === $documento->stato ? 'selected' : '' ?>><?= Html::e($stato->getLabel()) ?></option><?php endforeach; ?>
                                    </select>
                                    <noscript><button type="submit" class="btn btn-sm btn-outline-secondary"><?= Html::e($azioni['salva']) ?></button></noscript>
                                </form>
                            </td>
                            <td class="small"><?= Html::data($documento->dataConsegna) ?></td>
                            <td class="text-end"><a href="/documento-richiesto/update/documento/<?= Html::e($documento->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<form method="post" novalidate>
    <?php require __DIR__ . '/../commonParts/campiNascosti.php'; ?>
    <div class="card shadow-sm">
        <div class="card-header bg-white fw-semibold"><?= Html::e($sezioneRichiesta) ?></div>
        <div class="card-body row g-3">
            <?= Campo::data('dataRichiesta', $campi['dataRichiesta'], $formEntity, $errors, ['colonna' => 'col-md-3']) ?>
            <?= Campo::data('termineConsegna', $campi['termineConsegna'], $formEntity, $errors, ['colonna' => 'col-md-3']) ?>
            <?= Campo::testo('note', $campi['note'], $formEntity, $errors, ['colonna' => 'col-md-6', 'attributi' => 'maxlength="255"']) ?>
            <div class="col-12 small text-body-secondary"><?= Html::e($aiutoTermine) ?></div>
        </div>
    </div>
    <?php require __DIR__ . '/../commonParts/pulsantiForm.php'; ?>
</form>
<?php require Layout::percorso('footer'); ?>

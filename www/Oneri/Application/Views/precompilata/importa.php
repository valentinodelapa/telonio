<?php

use Telonio\Application\HelperClasses\Html;
use Telonio\Application\HelperClasses\Layout;

$sezioneOneri = 'importa';

require Layout::percorso('header');
require __DIR__ . '/../commonParts/nav.php';
?>
<h1 class="h3 mb-1"><?= Html::e($pageTitle) ?></h1>
<p class="text-body-secondary"><?= Html::e($aiuto) ?></p>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="post" enctype="multipart/form-data" class="row g-2 align-items-end">
            <input type="hidden" name="<?= Html::e(\Config\CSRF_TOKEN_KEY) ?>" value="<?= Html::e($csrfToken) ?>">
            <div class="col-md-8">
                <label for="file" class="form-label"><?= Html::e($campoFile) ?></label>
                <input type="file" class="form-control" id="file" name="file" accept=".xml,.zip,.p7m,application/xml,application/zip,application/pkcs7-mime" required>
            </div>
            <div class="col-md-4 d-grid"><button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1"></i><?= Html::e($azioni['importa']) ?></button></div>
        </form>
    </div>
</div>

<?php if (count($esiti) > 0): ?>
    <div class="card shadow-sm">
        <div class="card-header bg-white fw-semibold"><?= Html::e($sezioneEsiti) ?></div>
        <div class="table-responsive">
            <table class="table table-sm table-anagrafica align-middle mb-0">
                <thead class="table-light">
                    <tr><th><?= Html::e($campi['contribuente']) ?></th><th><?= Html::e($campi['anno']) ?></th><th><?= Html::e($colonnaEsito) ?></th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($esiti as $esito): ?>
                        <tr class="<?= $esito['importata'] ? '' : 'table-warning' ?>">
                            <td><?= Html::e($esito['soggetto']?->nominativo ?? '') ?> <div class="small font-monospace text-body-secondary"><?= Html::e($esito['codiceFiscale']) ?></div></td>
                            <td><?= Html::e($esito['anno']) ?></td>
                            <td class="small"><?= Html::e($esito['messaggio']) ?><?php if ($esito['avvisi'] !== []): ?><ul class="mb-0 text-warning-emphasis"><?php foreach ($esito['avvisi'] as $avviso): ?><li><?= Html::e($avviso) ?></li><?php endforeach; ?></ul><?php endif; ?></td>
                            <td class="text-end"><?php if ($esito['importata']): ?><a href="/precompilata/show/precompilata/<?= Html::e($esito['precompilata']->id) ?>" class="btn btn-sm btn-outline-primary"><?= Html::e($azioni['confronta']) ?></a><?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
<?php require Layout::percorso('footer'); ?>

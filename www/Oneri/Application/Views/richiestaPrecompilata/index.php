<?php

use Telonio\Application\HelperClasses\Html;
use Telonio\Application\HelperClasses\Layout;

$sezioneOneri = 'richieste';

require Layout::percorso('header');
require __DIR__ . '/../commonParts/nav.php';
?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-1">
    <h1 class="h3 mb-0 me-auto"><?= Html::e($pageTitle) ?></h1>
    <a href="/richiesta-precompilata/create" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i><?= Html::e($azioni['nuovaRichiesta']) ?></a>
</div>
<p class="text-body-secondary"><?= Html::e($aiuto) ?></p>

<div class="card shadow-sm">
    <?php if (count($richieste) === 0): ?>
        <div class="card-body text-center text-body-secondary py-5"><i class="bi bi-send fs-1 d-block mb-2"></i><?= Html::e($nessunaRichiesta) ?></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover table-anagrafica mb-0">
                <thead class="table-light">
                    <tr>
                        <th><?= Html::e($campi['modello']) ?></th>
                        <th><?= Html::e($campi['richiedente']) ?></th>
                        <th><?= Html::e($campi['stato']) ?></th>
                        <th><?= Html::e($campi['dataInvio']) ?></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($richieste as $richiesta): ?>
                        <?php $url = '/richiesta-precompilata/show/richiesta/' . $richiesta->id; ?>
                        <tr>
                            <td><a href="<?= Html::e($url) ?>" class="fw-semibold text-decoration-none"><?= Html::e($richiesta->modello->getLabel()) ?> <?= Html::e($richiesta->anno + 1) ?></a> <span class="small text-body-secondary">(<?= Html::e($campi['annoImposta']) ?> <?= Html::e($richiesta->anno) ?>)</span></td>
                            <td class="small"><?= Html::e($richiesta->richiedente->getEtichetta()) ?></td>
                            <td><span class="badge <?= Html::e($richiesta->stato->getClasseBadge()) ?>"><?= Html::e($richiesta->stato->getLabel()) ?></span></td>
                            <td class="small"><?= Html::data($richiesta->dataInvio) ?></td>
                            <td class="text-end"><a href="<?= Html::e($url) ?>" class="btn btn-sm btn-outline-primary"><?= Html::e($azioni['apri']) ?> <i class="bi bi-chevron-right"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require Layout::percorso('footer'); ?>

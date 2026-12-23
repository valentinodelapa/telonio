<?php

use Deleghe\Application\HelperClasses\Importo;
use Telonio\Application\HelperClasses\Html;
use Telonio\Application\HelperClasses\Layout;

$campoCsrf = '<input type="hidden" name="' . Html::e(\Config\CSRF_TOKEN_KEY) . '" value="' . Html::e($csrfToken) . '">';
$urlIntegra = '/precompilata/integra/precompilata/' . $precompilata->id;
$daIntegrare = count(array_filter($righe, fn(array $riga) => $riga['differenza'] > 0));

require Layout::percorso('header');
?>
<div class="d-flex flex-wrap align-items-start gap-3 mb-3">
    <div class="me-auto">
        <h1 class="h3 mb-1"><?= Html::e($pageTitle) ?></h1>
        <p class="text-body-secondary mb-0"><?= Html::e($soggetto->nominativo) ?> · <?= Html::e($importataIl) ?> <?= Html::data($precompilata->dataImportazione, 'd/m/Y H:i') ?> (<?= Html::e($precompilata->nomeFile) ?>)</p>
    </div>
    <?php if ($daIntegrare > 0): ?>
        <form method="post" action="<?= Html::e($urlIntegra) ?>"><?= $campoCsrf ?><button type="submit" class="btn btn-primary"><i class="bi bi-box-arrow-in-down me-1"></i><?= Html::e(sprintf($azioni['integraTutte'], $daIntegrare)) ?></button></form>
    <?php endif; ?>
</div>
<p class="small text-body-secondary"><?= Html::e($aiuto) ?></p>

<div class="card shadow-sm mb-3">
    <?php if (count($righe) === 0): ?>
        <div class="card-body text-center text-body-secondary py-4"><?= Html::e($nessunaVoce) ?></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm table-anagrafica align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th><?= Html::e($campi['tipoSpesa']) ?></th>
                        <th class="text-end"><?= Html::e($colonnaPrecompilata) ?></th>
                        <th class="text-end"><?= Html::e($colonnaArchivio) ?></th>
                        <th class="text-end"><?= Html::e($colonnaIntegrato) ?></th>
                        <th class="text-end"><?= Html::e($colonnaDifferenza) ?></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($righe as $riga): ?>
                        <tr class="<?= $riga['differenza'] > 0 ? 'table-warning' : ($riga['differenza'] < 0 ? 'table-info' : '') ?>">
                            <td class="small"><?= Html::e($riga['tipoSpesa']->getEtichetta()) ?><?= $riga['codiceFiscale'] === null ? '' : ' <span class="font-monospace">' . Html::e($riga['codiceFiscale']) . '</span>' ?></td>
                            <td class="text-end text-nowrap"><?= Html::e(Importo::euro($riga['precompilata'], true)) ?></td>
                            <td class="text-end text-nowrap"><?= Html::e(Importo::euro($riga['archivio'], true)) ?></td>
                            <td class="text-end text-nowrap"><?= Html::e(Importo::euro($riga['integrato'], true)) ?></td>
                            <td class="text-end text-nowrap fw-semibold"><?= Html::e(Importo::euro($riga['differenza'], true)) ?></td>
                            <td class="text-end">
                                <?php if ($riga['differenza'] > 0): ?>
                                    <form method="post" action="<?= Html::e($urlIntegra) ?>"><?= $campoCsrf ?><input type="hidden" name="tipoSpesa" value="<?= Html::e($riga['tipoSpesa']->id) ?>"><button type="submit" class="btn btn-sm btn-outline-primary"><?= Html::e($azioni['integra']) ?></button></form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<p class="small text-body-secondary"><?= Html::e($legenda) ?></p>
<form method="post" action="/precompilata/delete/precompilata/<?= Html::e($precompilata->id) ?>" data-conferma="<?= Html::e($confermaEliminaPrecompilata) ?>"><?= $campoCsrf ?><button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i><?= Html::e($azioni['eliminaPrecompilata']) ?></button></form>
<?php require Layout::percorso('footer'); ?>

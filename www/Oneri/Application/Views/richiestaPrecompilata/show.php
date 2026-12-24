<?php

use Deleghe\Application\HelperClasses\Importo;
use Oneri\Application\Enumerations\StatoRichiesta;
use Telonio\Application\HelperClasses\Html;
use Telonio\Application\HelperClasses\Layout;

$id = $richiesta->id;
$campoCsrf = '<input type="hidden" name="' . Html::e(\Config\CSRF_TOKEN_KEY) . '" value="' . Html::e($csrfToken) . '">';
$modificabile = $richiesta->isModificabile();
$numero = fn(?int $valore): string => $valore === null ? '' : Importo::euro((float) $valore);

require Layout::percorso('header');
?>
<div class="d-flex flex-wrap align-items-start gap-3 mb-3">
    <div class="me-auto">
        <h1 class="h3 mb-1"><?= Html::e($pageTitle) ?> <span class="badge <?= Html::e($richiesta->stato->getClasseBadge()) ?> fs-6 align-middle"><?= Html::e($richiesta->stato->getLabel()) ?></span></h1>
        <div class="text-body-secondary small">
            <?= Html::e($richiesta->tipoRichiedente->getLabel()) ?>: <?= Html::e($richiesta->richiedente->getEtichetta()) ?>
            <?php if ($richiesta->fornitore !== null): ?> · <?= Html::e($campi['fornitore']) ?>: <?= Html::e($richiesta->fornitore->getEtichetta()) ?><?php endif; ?>
            <?php if ($richiesta->dataInvio !== null): ?> · <?= Html::e($campi['dataInvio']) ?> <?= Html::data($richiesta->dataInvio) ?><?php endif; ?>
            <?php if ($richiesta->protocollo !== null): ?> · <?= Html::e($campi['protocollo']) ?> <span class="font-monospace"><?= Html::e($richiesta->protocollo) ?></span><?php endif; ?>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if ($modificabile): ?><a href="/richiesta-precompilata/update/richiesta/<?= Html::e($id) ?>" class="btn btn-outline-secondary"><i class="bi bi-pencil me-1"></i><?= Html::e($azioni['modifica']) ?></a><?php endif; ?>
        <?php if (count($errori) === 0): ?><a href="/richiesta-precompilata/scarica/richiesta/<?= Html::e($id) ?>" class="btn btn-primary"><i class="bi bi-download me-1"></i><?= Html::e($azioni['fileTelematico']) ?></a><?php endif; ?>
    </div>
</div>
<p class="small text-body-secondary"><?= Html::e($aiuto) ?></p>

<?php if (count($errori) > 0): ?>
    <div class="alert alert-warning small"><strong><?= Html::e($titoloErrori) ?></strong><ul class="mb-0"><?php foreach ($errori as $errore): ?><li><?= Html::e($errore) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="card shadow-sm mb-3">
    <div class="card-header bg-white fw-semibold"><i class="bi bi-people me-2 text-primary"></i><?= Html::e($sezioneContribuenti) ?> <span class="badge text-bg-light"><?= count($contribuenti) ?></span></div>
    <?php if (count($contribuenti) === 0): ?>
        <div class="card-body text-center text-body-secondary py-4"><?= Html::e($nessunContribuente) ?></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm table-anagrafica align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th><?= Html::e($campi['contribuente']) ?></th>
                        <th><?= Html::e($campi['delega']) ?></th>
                        <th class="text-end"><?= Html::e($campi['redditoComplessivo']) ?></th>
                        <th class="text-end"><?= Html::e($campi['rigoDifferenza']) ?></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($contribuenti as $contribuente): ?>
                        <tr>
                            <td><?= Html::e($contribuente->soggetto->nominativo) ?> <div class="small text-body-secondary font-monospace"><?= Html::e($contribuente->soggetto->codiceFiscale) ?></div></td>
                            <td class="small"><?= Html::e($contribuente->delegaPrecompilata->getEtichetta()) ?></td>
                            <?php if ($contribuente->assenzaDichiarazione): ?>
                                <td colspan="2" class="small text-body-secondary text-end"><?= Html::e($campi['assenzaDichiarazione']) ?></td>
                            <?php else: ?>
                                <td class="text-end text-nowrap"><?= Html::e($numero($contribuente->redditoComplessivo)) ?></td>
                                <td class="text-end text-nowrap"><?= Html::e($numero($contribuente->rigoDifferenza)) ?></td>
                            <?php endif; ?>
                            <td class="text-end text-nowrap">
                                <?php if ($modificabile): ?>
                                    <a href="/richiesta-precompilata/contribuente/contribuente/<?= Html::e($contribuente->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                                    <form method="post" action="/richiesta-precompilata/togli/contribuente/<?= Html::e($contribuente->id) ?>" class="d-inline"><?= $campoCsrf ?><button type="submit" class="btn btn-sm btn-outline-danger" title="<?= Html::e($azioni['togli']) ?>"><i class="bi bi-x-lg"></i></button></form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if ($modificabile): ?>
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white fw-semibold"><i class="bi bi-person-plus me-2 text-primary"></i><?= Html::e($sezioneAggiungi) ?></div>
        <div class="card-body">
            <form method="get" action="/richiesta-precompilata/show/richiesta/<?= Html::e($id) ?>" class="row g-2 mb-3">
                <div class="col-md-8"><input type="search" class="form-control" name="testo" value="<?= Html::e($testo) ?>" placeholder="<?= Html::e($segnapostoRicerca) ?>" aria-label="<?= Html::e($segnapostoRicerca) ?>"></div>
                <div class="col-md-4 d-grid"><button type="submit" class="btn btn-outline-primary"><?= Html::e($azioni['cerca']) ?></button></div>
            </form>
            <?php if ($testo !== '' && count($candidati) === 0): ?>
                <p class="small text-body-secondary mb-0"><?= Html::e($nessunCandidato) ?></p>
            <?php elseif (count($candidati) > 0): ?>
                <form method="post" action="/richiesta-precompilata/aggiungi/richiesta/<?= Html::e($id) ?>">
                    <?= $campoCsrf ?>
                    <ul class="list-group mb-2">
                        <?php foreach ($candidati as ['soggetto' => $soggetto, 'delega' => $delega]): ?>
                            <li class="list-group-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="soggetti[]" value="<?= Html::e($soggetto->id) ?>" id="soggetto-<?= Html::e($soggetto->id) ?>" <?= $delega === null ? 'disabled' : '' ?>>
                                    <label class="form-check-label" for="soggetto-<?= Html::e($soggetto->id) ?>"><?= Html::e($soggetto->nominativo) ?> <span class="small text-body-secondary font-monospace"><?= Html::e($soggetto->codiceFiscale) ?></span></label>
                                    <div class="small <?= $delega === null ? 'text-warning-emphasis' : 'text-body-secondary' ?>">
                                        <?php if ($delega === null): ?><?= Html::e($senzaDelega) ?> <a href="/delega-precompilata/create/soggetto/<?= Html::e($soggetto->id) ?>"><?= Html::e($azioni['nuovaDelega']) ?></a><?php else: ?><?= Html::e($delega->getEtichetta()) ?><?php endif; ?>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i><?= Html::e($azioni['aggiungiSelezionati']) ?></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<div class="d-flex flex-wrap gap-2">
    <?php if ($modificabile): ?>
        <form method="post" action="/richiesta-precompilata/inviata/richiesta/<?= Html::e($id) ?>" class="d-flex gap-2">
            <?= $campoCsrf ?>
            <input type="text" class="form-control" name="protocollo" placeholder="<?= Html::e($segnapostoProtocollo) ?>" aria-label="<?= Html::e($campi['protocollo']) ?>" maxlength="30">
            <button type="submit" class="btn btn-outline-success text-nowrap"><i class="bi bi-check2-circle me-1"></i><?= Html::e($azioni['segnaInviata']) ?></button>
        </form>
        <form method="post" action="/richiesta-precompilata/delete/richiesta/<?= Html::e($id) ?>" class="ms-auto" data-conferma="<?= Html::e($confermaElimina) ?>"><?= $campoCsrf ?><button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i><?= Html::e($azioni['elimina']) ?></button></form>
    <?php else: ?>
        <form method="post" action="/richiesta-precompilata/riporta-bozza/richiesta/<?= Html::e($id) ?>"><?= $campoCsrf ?><button type="submit" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise me-1"></i><?= Html::e($azioni['riportaBozza']) ?></button></form>
        <?php if ($richiesta->isAnnullabile()): ?>
            <a href="/richiesta-precompilata/annullamento/richiesta/<?= Html::e($id) ?>" class="btn btn-outline-danger ms-auto"><i class="bi bi-file-earmark-x me-1"></i><?= Html::e($azioni['fileAnnullamento']) ?></a>
            <form method="post" action="/richiesta-precompilata/annullata/richiesta/<?= Html::e($id) ?>" data-conferma="<?= Html::e($confermaAnnullata) ?>"><?= $campoCsrf ?><button type="submit" class="btn btn-outline-danger"><i class="bi bi-x-circle me-1"></i><?= Html::e($azioni['segnaAnnullata']) ?></button></form>
        <?php elseif ($richiesta->stato === StatoRichiesta::inviata): ?>
            <span class="small text-body-secondary align-self-center"><?= Html::e($senzaProgressivo) ?></span>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php require Layout::percorso('footer'); ?>

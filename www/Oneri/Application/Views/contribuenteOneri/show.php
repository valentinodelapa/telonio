<?php

use Deleghe\Application\HelperClasses\Importo;
use Telonio\Application\HelperClasses\Html;
use Telonio\Application\HelperClasses\Layout;

$id = $soggetto->id;
$campoCsrf = '<input type="hidden" name="' . Html::e(\Config\CSRF_TOKEN_KEY) . '" value="' . Html::e($csrfToken) . '">';
$urlAnno = '/contribuente-oneri/show/soggetto/' . $id . '/anno/';
$totaleSpese = array_sum(array_map(fn($spesa) => $spesa->isAmmessa() ? $spesa->getImportoACarico() : 0.0, $spese));

require Layout::percorso('header');
?>
<div class="d-flex flex-wrap align-items-start gap-3 mb-3">
    <div class="me-auto">
        <h1 class="h3 mb-1"><i class="bi bi-wallet2 me-2 text-primary"></i><?= Html::e($soggetto->nominativo) ?> <span class="text-body-secondary fw-normal">· <?= Html::e($titoloAnno) ?> <?= Html::e($anno) ?></span></h1>
        <div class="text-body-secondary">
            <span class="font-monospace"><?= Html::e($soggetto->codiceFiscale) ?></span>
            · <a href="/soggetto/show/soggetto/<?= Html::e($id) ?>"><?= Html::e($schedaAnagrafica) ?></a>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php require __DIR__ . '/../commonParts/selettoreAnno.php'; ?>
        <a href="/spesa/carica/soggetto/<?= Html::e($id) ?>/anno/<?= Html::e($anno) ?>" class="btn btn-outline-primary"><i class="bi bi-cloud-arrow-up me-1"></i><?= Html::e($azioni['caricaDocumenti']) ?></a>
        <a href="/spesa/create/soggetto/<?= Html::e($id) ?>/anno/<?= Html::e($anno) ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i><?= Html::e($azioni['nuovaSpesa']) ?></a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-list-check me-2 text-primary"></i><?= Html::e($sezioneDocumenti) ?></div>
            <div class="card-body">
                <?php if ($conteggioDocumenti === null || $conteggioDocumenti['totale'] === 0): ?>
                    <p class="small text-body-secondary"><?= Html::e($nessunaRaccolta) ?></p>
                <?php else: ?>
                    <p class="mb-1"><?= Html::e(sprintf($documentiConsegnati, $conteggioDocumenti['consegnati'], $conteggioDocumenti['totale'])) ?></p>
                    <?php if ($raccolta->termineConsegna !== null): ?><p class="small text-body-secondary mb-1"><?= Html::e($campi['termineConsegna']) ?>: <?= Html::data($raccolta->termineConsegna) ?></p><?php endif; ?>
                <?php endif; ?>
                <a href="/raccolta-documenti/show/soggetto/<?= Html::e($id) ?>/anno/<?= Html::e($anno) ?>" class="btn btn-sm btn-outline-primary"><?= Html::e($azioni['gestisciDocumenti']) ?></a>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-cloud-arrow-down me-2 text-primary"></i><?= Html::e($sezionePrecompilata) ?></div>
            <div class="card-body">
                <?php if ($precompilata === null): ?>
                    <p class="small text-body-secondary"><?= Html::e($nessunaPrecompilata) ?></p>
                    <a href="/precompilata/importa" class="btn btn-sm btn-outline-primary"><?= Html::e($azioni['importaPrecompilata']) ?></a>
                <?php else: ?>
                    <p class="small mb-2"><?= Html::e($importataIl) ?> <?= Html::data($precompilata->dataImportazione, 'd/m/Y H:i') ?> <span class="text-body-secondary">(<?= Html::e($precompilata->nomeFile) ?>)</span></p>
                    <a href="/precompilata/show/precompilata/<?= Html::e($precompilata->id) ?>" class="btn btn-sm btn-outline-primary"><?= Html::e($azioni['confronta']) ?></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-pen me-2 text-primary"></i><?= Html::e($sezioneDeleghe) ?></div>
            <div class="card-body">
                <?php if (count($deleghe) === 0): ?>
                    <p class="small text-body-secondary"><?= Html::e($nessunaDelega) ?></p>
                <?php else: ?>
                    <ul class="list-unstyled small mb-2">
                        <?php foreach ($deleghe as $delega): ?>
                            <li><a href="/delega-precompilata/update/delega/<?= Html::e($delega->id) ?>/anno/<?= Html::e($anno) ?>"><?= Html::e($delega->getEtichetta()) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <a href="/delega-precompilata/create/soggetto/<?= Html::e($id) ?>/anno/<?= Html::e($anno) ?>" class="btn btn-sm btn-outline-primary"><?= Html::e($azioni['nuovaDelega']) ?></a>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-header bg-white fw-semibold"><i class="bi bi-receipt me-2 text-primary"></i><?= Html::e($sezioneSpese) ?></div>
    <?php if (count($spese) === 0): ?>
        <div class="card-body text-center text-body-secondary py-4"><?= Html::e($nessunaSpesa) ?></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm table-anagrafica align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th><?= Html::e($campi['tipoSpesa']) ?></th>
                        <th><?= Html::e($campi['familiare']) ?></th>
                        <th><?= Html::e($campi['dataPagamento']) ?></th>
                        <th><?= Html::e($campi['descrizione']) ?></th>
                        <th class="text-end"><?= Html::e($campi['importo']) ?></th>
                        <th class="text-end"><?= Html::e($colonnaACarico) ?></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($spese as $spesa): ?>
                        <tr class="<?= $spesa->daCompletare ? 'table-info' : ($spesa->isAmmessa() ? '' : 'table-warning') ?>">
                            <td class="small"><?= Html::e($spesa->tipoSpesa->getEtichetta()) ?></td>
                            <td class="small"><?= Html::e($spesa->familiare?->nominativo ?? $contribuenteStesso) ?></td>
                            <td class="small text-nowrap"><?= $spesa->riepilogativa ? '<span class="badge text-bg-light">' . Html::e($riepilogativa) . '</span>' : Html::data($spesa->dataPagamento) ?></td>
                            <td class="small">
                                <?= Html::e($spesa->descrizione) ?>
                                <span class="badge <?= Html::e($spesa->origine->getClasseBadge()) ?>"><?= Html::e($spesa->origine->getLabel()) ?></span>
                                <?php if ($spesa->daCompletare): ?><span class="badge text-bg-info"><?= Html::e($daCompletare) ?></span><?php elseif ($spesa->isAmmessa() === false): ?><span class="badge text-bg-warning"><?= Html::e($nonAmmessa) ?></span><?php endif; ?>
                                <?php if ($spesa->haAllegato()): ?><a href="/spesa/scarica/spesa/<?= Html::e($spesa->id) ?>" title="<?= Html::e($spesa->nomeFileAllegato) ?>"><i class="bi bi-paperclip"></i></a><?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap"><?= Html::e(Importo::euro($spesa->importo)) ?></td>
                            <td class="text-end text-nowrap"><?= Html::e(Importo::euro($spesa->getImportoACarico())) ?></td>
                            <td class="text-end"><a href="/spesa/update/spesa/<?= Html::e($spesa->id) ?>" class="btn btn-sm <?= $spesa->daCompletare ? 'btn-primary' : 'btn-outline-secondary' ?>" title="<?= Html::e($spesa->daCompletare ? $azioni['completa'] : $azioni['modifica']) ?>"><i class="bi <?= $spesa->daCompletare ? 'bi-input-cursor-text' : 'bi-pencil' ?>"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="fw-semibold"><td colspan="5"><?= Html::e($totaleAmmesso) ?></td><td class="text-end text-nowrap"><?= Html::e(Importo::euro($totaleSpese)) ?></td><td></td></tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-header bg-white fw-semibold"><i class="bi bi-calculator me-2 text-primary"></i><?= Html::e($sezioneRighi) ?></div>
    <div class="card-body pb-0"><p class="small text-body-secondary"><?= Html::e($aiutoRighi) ?></p></div>
    <?php if (count($voci) === 0): ?>
        <div class="card-body text-center text-body-secondary py-4"><?= Html::e($nessunRigo) ?></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm table-anagrafica mb-0">
                <thead class="table-light">
                    <tr>
                        <th><?= Html::e($colonnaRigo) ?></th>
                        <th><?= Html::e($campi['tipoSpesa']) ?></th>
                        <th><?= Html::e($campi['familiare']) ?></th>
                        <th class="text-end"><?= Html::e($campi['importo']) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($voci as $voce): ?>
                        <tr>
                            <td class="font-monospace small"><?= Html::e($voce->tipoSpesa->rigo730) ?> / <?= Html::e(substr($voce->getCampo(), 0, 4)) ?></td>
                            <td class="small"><?= Html::e($voce->tipoSpesa->getEtichetta()) ?><?= $voce->codiceFiscale === null ? '' : ' <span class="font-monospace">' . Html::e($voce->codiceFiscale) . '</span>' ?></td>
                            <td class="small"><?= Html::e($voce->familiare?->nominativo ?? '') ?></td>
                            <td class="text-end text-nowrap"><?= Html::e(Importo::euro($voce->importo)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php if (count($avvisi) > 0): ?>
        <div class="card-body"><div class="alert alert-warning small mb-0"><ul class="mb-0"><?php foreach ($avvisi as $avviso): ?><li><?= Html::e($avviso) ?></li><?php endforeach; ?></ul></div></div>
    <?php endif; ?>
</div>
<?php require Layout::percorso('footer'); ?>

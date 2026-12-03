<?php

use Telonio\Application\HelperClasses\Html;
use Telonio\Application\HelperClasses\Layout;
use Deleghe\Application\Enumerations\CanaleConsegna;
use Deleghe\Application\Services\EsitoControllo;

$sezioneDeleghe = 'deleghe';
$valoreData = fn($data): string => $data === null ? '' : $data->format('Y-m-d');

require Layout::percorso('header');
require __DIR__ . '/../commonParts/navDeleghe.php';
?>
<h1 class="h3 mb-2"><?= Html::e($pageTitle) ?></h1>
<p class="small text-body-secondary"><?= Html::e($aiuto) ?></p>

<form method="get" action="/delega/elenco" class="card shadow-sm mb-3">
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-3">
            <label for="stato" class="form-label small mb-0"><?= Html::e($campi['stato']) ?></label>
            <select class="form-select" id="stato" name="stato">
                <option value="tutti"><?= Html::e($tutti) ?></option>
                <?php foreach ($stati as $stato): ?>
                    <option value="<?= Html::e($stato->value) ?>" <?= $filtri['stato'] === $stato ? 'selected' : '' ?>><?= Html::e($stato->getLabel()) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label for="dal" class="form-label small mb-0"><?= Html::e($scadenzaDal) ?></label>
            <input type="date" class="form-control" id="dal" name="dal" value="<?= Html::e($valoreData($filtri['dal'])) ?>">
        </div>
        <div class="col-6 col-md-3">
            <label for="al" class="form-label small mb-0"><?= Html::e($scadenzaAl) ?></label>
            <input type="date" class="form-control" id="al" name="al" value="<?= Html::e($valoreData($filtri['al'])) ?>">
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-outline-primary"><?= Html::e($azioni['cerca']) ?></button>
        </div>
    </div>
</form>

<form method="post" action="/delega/zip" data-ricarica-dopo-download>
    <?php require __DIR__ . '/../commonParts/campiNascosti.php'; ?>
    <input type="hidden" name="segnaleDownload" value="">
    <input type="hidden" name="filtroStato" value="<?= Html::e($filtri['stato']?->value ?? 'tutti') ?>">
    <input type="hidden" name="filtroDal" value="<?= Html::e($valoreData($filtri['dal'])) ?>">
    <input type="hidden" name="filtroAl" value="<?= Html::e($valoreData($filtri['al'])) ?>">

    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white fw-semibold d-flex align-items-center gap-2">
            <span class="me-auto"><?= Html::e($deleghe) ?></span>
            <span class="small fw-normal text-body-secondary"><?= Html::e(sprintf($numeroDeleghe, count($voci), $totaleRisultati)) ?></span>
        </div>
        <?php if (count($voci) === 0): ?>
            <div class="card-body text-center text-body-secondary py-5"><i class="bi bi-inbox fs-1 d-block mb-2"></i><?= Html::e($nessuna) ?></div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover table-anagrafica mb-0">
                    <thead class="table-light">
                        <tr>
                            <th><input class="form-check-input" type="checkbox" data-seleziona-tutti="input[name='deleghe[]']" aria-label="<?= Html::e($selezionaTutte) ?>" title="<?= Html::e($selezionaTutte) ?>"></th>
                            <th><?= Html::e($campi['scadenza']) ?></th>
                            <th><?= Html::e($campi['soggetto']) ?></th>
                            <th><?= Html::e($campi['modello']) ?></th>
                            <th><?= Html::e($campi['stato']) ?></th>
                            <th class="text-end"><?= Html::e($campi['saldoFinale']) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($voci as ['delega' => $delega, 'totali' => $totali]): ?>
                            <tr>
                                <td><input class="form-check-input" type="checkbox" name="deleghe[]" value="<?= Html::e($delega->id) ?>" aria-label="<?= Html::e($delega->soggetto->nominativo) ?>"></td>
                                <td class="text-nowrap"><a href="/delega/show/delega/<?= Html::e($delega->id) ?>" class="fw-semibold text-decoration-none"><?= Html::data($delega->scadenza) ?></a></td>
                                <td>
                                    <?= Html::e($delega->soggetto->nominativo) ?>
                                    <span class="small text-body-secondary font-monospace"><?= Html::e($delega->soggetto->codiceFiscale) ?></span>
                                    <?= $delega->descrizione !== null ? '<div class="small text-body-secondary">' . Html::e($delega->descrizione) . '</div>' : '' ?>
                                </td>
                                <td class="small"><?= Html::e($delega->modello->getLabel()) ?></td>
                                <td>
                                    <span class="badge <?= Html::e($delega->stato->getClasseBadge()) ?>"><?= Html::e($delega->stato->getLabel()) ?></span>
                                    <?php if ($delega->dataConsegna !== null): ?><div class="small text-body-secondary"><?= Html::data($delega->dataConsegna) ?><?= $delega->canaleConsegna !== null ? ' · ' . Html::e($delega->canaleConsegna->getLabel()) : '' ?></div><?php endif; ?>
                                    <?php if ($delega->dataQuietanza !== null): ?><div class="small text-body-secondary"><?= Html::e($campi['dataQuietanza']) ?> <?= Html::data($delega->dataQuietanza) ?></div><?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap fw-semibold"><?= EsitoControllo::euro($totali['debito'] - $totali['credito']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($totaleRisultati > count($voci)): ?>
                <div class="card-footer small text-body-secondary"><?= Html::e(sprintf($oltreIlMassimo, $massimoElenco)) ?></div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php if (count($voci) > 0): ?>
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold"><i class="bi bi-printer me-1"></i><?= Html::e($titoloZip) ?></div>
                    <div class="card-body d-flex flex-column gap-2">
                        <div class="small text-body-secondary"><?= Html::e(sprintf($aiutoZip, $massimoStampa)) ?></div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="copie" name="copie" value="1" checked>
                            <label class="form-check-label" for="copie"><?= Html::e($tutteLeCopie) ?></label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="conferma" name="conferma" value="1" data-cambia-stato checked>
                            <label class="form-check-label" for="conferma"><?= Html::e($confermaBozze) ?></label>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="consegna" name="consegna" value="1" data-cambia-stato>
                                <label class="form-check-label" for="consegna"><?= Html::e($segnaConsegnate) ?></label>
                            </div>
                            <select class="form-select form-select-sm w-auto" name="canaleConsegnaZip" aria-label="<?= Html::e($etichettaCanaleConsegna) ?>">
                                <?php foreach ($canaliConsegna as $canale): ?>
                                    <option value="<?= Html::e($canale->value) ?>" <?= $canale === CanaleConsegna::aMano ? 'selected' : '' ?>><?= Html::e($canale->getLabel()) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="small text-body-secondary"><?= Html::e($aiutoConsegna) ?></div>
                        <div class="mt-auto d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary" formaction="/delega/stampa-massiva" formtarget="_blank"><i class="bi bi-printer me-1"></i><?= Html::e($azioni['stampaSelezionate']) ?></button>
                            <button type="submit" class="btn btn-outline-primary"><i class="bi bi-download me-1"></i><?= Html::e($azioni['scaricaZip']) ?></button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold"><i class="bi bi-arrow-right-circle me-1"></i><?= Html::e($titoloStato) ?></div>
                    <div class="card-body d-flex flex-column gap-2">
                        <div class="small text-body-secondary"><?= Html::e($aiutoStato) ?></div>
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <label for="nuovoStato" class="form-label small mb-0"><?= Html::e($nuovoStato) ?></label>
                                <select class="form-select form-select-sm" id="nuovoStato" name="nuovoStato">
                                    <option value=""><?= Html::e($selezionare) ?></option>
                                    <?php foreach ($passaggiMassivi as $passaggio): ?>
                                        <option value="<?= Html::e($passaggio->value) ?>"><?= Html::e($passaggio->getLabel()) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label for="dataConsegna" class="form-label small mb-0"><?= Html::e($campi['dataConsegna']) ?></label>
                                <input type="date" class="form-control form-control-sm" id="dataConsegna" name="dataConsegna" value="<?= Html::data(new DateTime(), 'Y-m-d') ?>">
                            </div>
                            <div class="col-sm-6">
                                <label for="canaleConsegna" class="form-label small mb-0"><?= Html::e($etichettaCanaleConsegna) ?></label>
                                <select class="form-select form-select-sm" id="canaleConsegna" name="canaleConsegna">
                                    <option value=""><?= Html::e($selezionare) ?></option>
                                    <?php foreach ($canaliConsegna as $canale): ?><option value="<?= Html::e($canale->value) ?>"><?= Html::e($canale->getLabel()) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label for="dataQuietanza" class="form-label small mb-0"><?= Html::e($campi['dataQuietanza']) ?></label>
                                <input type="date" class="form-control form-control-sm" id="dataQuietanza" name="dataQuietanza" title="<?= Html::e($aiutoDataQuietanza) ?>">
                            </div>
                            <div class="col-sm-6">
                                <label for="canalePagamento" class="form-label small mb-0"><?= Html::e($campi['canalePagamento']) ?></label>
                                <select class="form-select form-select-sm" id="canalePagamento" name="canalePagamento">
                                    <option value=""><?= Html::e($selezionare) ?></option>
                                    <?php foreach ($canaliPagamento as $canale): ?><option value="<?= Html::e($canale->value) ?>"><?= Html::e($canale->getLabel()) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="small text-body-secondary"><?= Html::e($aiutoCampiStato) ?></div>
                        <div class="mt-auto"><button type="submit" class="btn btn-outline-primary" formaction="/delega/stato-massivo" formnovalidate data-naviga><i class="bi bi-check2-all me-1"></i><?= Html::e($azioni['cambiaStato']) ?></button></div>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-header bg-white fw-semibold"><i class="bi bi-send me-1"></i><?= Html::e($titoloInvio) ?></div>
                    <div class="card-body d-flex flex-column gap-2">
                        <div class="small text-body-secondary"><?= Html::e(sprintf($aiutoInvio, $massimoInvio)) ?></div>
                        <?php if (count($caselleConfigurate) === 0): ?>
                            <div class="alert alert-warning mb-0"><?= Html::e($nessunaCasella) ?> <a href="/casella-posta/index"><?= Html::e($configuraCaselle) ?></a></div>
                        <?php else: ?>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label for="regolaCasella" class="form-label small mb-0"><?= Html::e($regolaCasella) ?></label>
                                    <select class="form-select form-select-sm" id="regolaCasella" name="regolaCasella">
                                        <?php if (count($caselleConfigurate) === 2): ?><option value="<?= Html::e($regolaPecOEmail) ?>"><?= Html::e($pecOEmail) ?></option><?php endif; ?>
                                        <?php foreach ($caselleConfigurate as $casella): ?>
                                            <option value="<?= Html::e($casella->value) ?>"><?= Html::e(sprintf($soloCasella, $casella->getLabel())) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 d-flex flex-column justify-content-end gap-1">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" id="confermaInvio" name="confermaInvio" value="1" checked>
                                        <label class="form-check-label small" for="confermaInvio"><?= Html::e($confermaBozzeInvio) ?></label>
                                    </div>
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" id="copieInvio" name="copieInvio" value="1" checked>
                                        <label class="form-check-label small" for="copieInvio"><?= Html::e($tutteLeCopie) ?></label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label for="oggettoInvio" class="form-label small mb-0"><?= Html::e($campi['oggetto']) ?></label>
                                    <input type="text" class="form-control form-control-sm" id="oggettoInvio" name="oggettoInvio" value="<?= Html::e($modelloOggetto) ?>" maxlength="255">
                                </div>
                                <div class="col-12">
                                    <label for="testoInvio" class="form-label small mb-0"><?= Html::e($campi['testo']) ?></label>
                                    <textarea class="form-control form-control-sm font-monospace" id="testoInvio" name="testoInvio" rows="9"><?= Html::e($modelloTesto) ?></textarea>
                                    <div class="form-text"><?= Html::e($segnapostoDisponibili) ?>
                                        <?php foreach ($segnaposto as $nome => $descrizione): ?><code>{<?= Html::e($nome) ?>}</code> <?= Html::e($descrizione) ?><?= $nome === array_key_last($segnaposto) ? '.' : ';' ?> <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <div><button type="submit" class="btn btn-primary" formaction="/delega/invio-massivo" formnovalidate data-naviga data-conferma="<?= Html::e($confermaInvioMassivo) ?>"><i class="bi bi-send me-1"></i><?= Html::e($azioni['inviaClienti']) ?></button></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</form>
<?php require Layout::percorso('footer'); ?>

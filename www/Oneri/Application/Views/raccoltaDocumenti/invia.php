<?php

use Telonio\Application\Enumerations\TipoCasellaPosta;
use Telonio\Application\HelperClasses\Html;
use Telonio\Application\HelperClasses\Layout;
use Telonio\Application\HelperClasses\Risorsa;

$percorso = '/soggetto/' . $soggetto->id . '/anno/' . $anno;
$urlRaccolta = '/raccolta-documenti/show' . $percorso;
$campoCsrf = '<input type="hidden" name="' . Html::e(\Config\CSRF_TOKEN_KEY) . '" value="' . Html::e($csrfToken) . '">';
$classeErrore = fn(string $campo): string => isset($erroriInvio[$campo]) ? 'is-invalid' : '';
$errore = fn(string $campo): string => isset($erroriInvio[$campo]) ? '<div class="invalid-feedback d-block">' . Html::e($erroriInvio[$campo]) . '</div>' : '';
$senzaCaselle = count($caselle) === 0;

require Layout::percorso('header');
?>
<h1 class="h3 mb-1"><i class="bi bi-send me-2 text-primary"></i><?= Html::e($pageTitle) ?></h1>
<p class="text-body-secondary mb-3"><?= Html::e($soggetto->nominativo) ?> · <?= Html::e(sprintf($documentiDaRichiedere, count($documenti))) ?></p>
<p class="small text-body-secondary"><?= Html::e($aiuto) ?></p>

<?php if (isset($erroriInvio['invio'])): ?>
    <div class="alert alert-danger"><i class="bi bi-x-octagon me-1"></i><?= Html::e($erroriInvio['invio']) ?></div>
<?php endif; ?>
<?php if ($senzaCaselle): ?>
    <div class="alert alert-warning small">
        <?= Html::e($nessunaCasella) ?>
        <?php if ($utente->isAmministratore()): ?><a href="/casella-posta/index" class="alert-link"><?= Html::e($configuraCaselle) ?></a><?php endif; ?>
    </div>
<?php endif; ?>

<form method="post" action="/raccolta-documenti/invia<?= Html::e($percorso) ?>" novalidate>
    <?= $campoCsrf ?>
    <div class="card shadow-sm">
        <div class="card-body row g-3">
            <?php if ($senzaCaselle === false): ?>
                <div class="col-md-4">
                    <label class="form-label"><?= Html::e($campi['tipoCasella']) ?> *</label>
                    <div>
                        <?php foreach (TipoCasellaPosta::cases() as $tipo): ?>
                            <?php $disponibile = in_array($tipo, $caselle, true); ?>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input <?= $classeErrore('tipoCasella') ?>" type="radio" name="tipoCasella" id="tipo-<?= Html::e($tipo->value) ?>" value="<?= Html::e($tipo->value) ?>"
                                       data-proponi="destinatario" data-valore="<?= Html::e($indirizzi[$tipo->value][0] ?? '') ?>" <?= $dati['tipoCasella'] === $tipo ? 'checked' : '' ?> <?= $disponibile ? '' : 'disabled' ?>>
                                <label class="form-check-label" for="tipo-<?= Html::e($tipo->value) ?>"><i class="bi <?= Html::e($tipo->getIcona()) ?> me-1"></i><?= Html::e($tipo->getLabel()) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?= $errore('tipoCasella') ?>
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="destinatario"><?= Html::e($campi['destinatario']) ?> *</label>
                    <input type="email" class="form-control <?= $classeErrore('destinatario') ?>" id="destinatario" name="destinatario" value="<?= Html::e($dati['destinatario']) ?>" maxlength="255" list="indirizzi-cliente" required autocomplete="off">
                    <datalist id="indirizzi-cliente">
                        <?php foreach (TipoCasellaPosta::cases() as $tipo): ?>
                            <?php foreach ($indirizzi[$tipo->value] as $indirizzo): ?><option value="<?= Html::e($indirizzo) ?>"><?= Html::e($tipo->getLabel()) ?></option><?php endforeach; ?>
                        <?php endforeach; ?>
                    </datalist>
                    <?= $errore('destinatario') ?>
                    <?php if (count($indirizzi[TipoCasellaPosta::email->value]) + count($indirizzi[TipoCasellaPosta::pec->value]) === 0): ?><div class="form-text"><?= Html::e($aiutoSenzaRecapiti) ?></div><?php endif; ?>
                </div>
            <?php endif; ?>
            <div class="col-12">
                <label class="form-label" for="oggetto"><?= Html::e($campi['oggetto']) ?> *</label>
                <input type="text" class="form-control <?= $classeErrore('oggetto') ?>" id="oggetto" name="oggetto" value="<?= Html::e($dati['oggetto']) ?>" maxlength="255" required>
                <?= $errore('oggetto') ?>
            </div>
            <div class="col-12">
                <div class="d-flex align-items-end mb-2">
                    <label class="form-label mb-0 me-auto" for="testo"><?= Html::e($campi['testo']) ?> *</label>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-copia="#testo"><i class="bi bi-clipboard me-1"></i><?= Html::e($azioni['copiaTesto']) ?></button>
                </div>
                <textarea class="form-control <?= $classeErrore('testo') ?>" id="testo" name="testo" rows="16" required><?= Html::e($dati['testo']) ?></textarea>
                <?= $errore('testo') ?>
            </div>
        </div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2 mt-4">
        <?php if ($senzaCaselle === false): ?><button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i><?= Html::e($azioni['inviaRichiesta']) ?></button><?php endif; ?>
        <button type="submit" form="segna-richiesti" class="btn btn-outline-primary"><i class="bi bi-check2-square me-1"></i><?= Html::e($azioni['segnaRichiesti']) ?></button>
        <a href="<?= Html::e($urlRaccolta) ?>" class="btn btn-outline-secondary"><?= Html::e($azioni['annulla']) ?></a>
        <span class="ms-auto small text-body-secondary"><?= Html::e($aiutoAltriCanali) ?></span>
    </div>
</form>
<form method="post" action="/raccolta-documenti/segna-richiesti<?= Html::e($percorso) ?>" id="segna-richiesti"><?= $campoCsrf ?></form>
<script src="<?= Html::e(Risorsa::url('/javascript/oneri.js')) ?>"></script>
<?php require Layout::percorso('footer'); ?>

<?php

use Telonio\Application\HelperClasses\Campo;
use Telonio\Application\HelperClasses\Html;
use Telonio\Application\HelperClasses\Layout;

$urlAnnulla = isset($richiesta->id) ? '/richiesta-precompilata/show/richiesta/' . $richiesta->id : '/richiesta-precompilata/index';
$campoCsrf = '<input type="hidden" name="' . Html::e(\Config\CSRF_TOKEN_KEY) . '" value="' . Html::e($csrfToken) . '">';
$sceltaAnni = array_combine($anni, $anni);

require Layout::percorso('header');
?>
<h1 class="h3 mb-1"><?= Html::e($pageTitle) ?></h1>
<p class="small text-body-secondary"><?= Html::e($aiuto) ?></p>

<form method="post" novalidate>
    <?php require __DIR__ . '/../commonParts/campiNascosti.php'; ?>
    <div class="card shadow-sm">
        <div class="card-body row g-3">
            <?= Campo::selezione('anno', $campi['annoImposta'], $formEntity, $errors, $sceltaAnni, ['richiesto' => true, 'colonna' => 'col-md-3']) ?>
            <?= Campo::selezioneEnum('modello', $campi['modello'], $formEntity, $errors, $modelli, ['richiesto' => true, 'colonna' => 'col-md-3']) ?>
            <?= Campo::selezioneEnum('tipoRichiedente', $campi['tipoRichiedente'], $formEntity, $errors, $tipiRichiedente, ['richiesto' => true, 'colonna' => 'col-md-6']) ?>
            <?= Campo::selezione('richiedente', $campi['richiedente'], $formEntity, $errors, $intermediari, ['richiesto' => true, 'colonna' => 'col-md-6', 'vuota' => $selezionare]) ?>
            <?= Campo::selezione('fornitore', $campi['fornitore'], $formEntity, $errors, $intermediari, ['colonna' => 'col-md-6', 'vuota' => $stessoRichiedente]) ?>
            <?= Campo::testo('cellulare', $campi['cellulare'], $formEntity, $errors, ['colonna' => 'col-md-4', 'attributi' => 'maxlength="15" inputmode="tel"']) ?>
            <?= Campo::testo('email', $campi['email'], $formEntity, $errors, ['tipo' => 'email', 'colonna' => 'col-md-8', 'attributi' => 'maxlength="50"']) ?>
            <?php if (count($intermediari) === 0): ?><div class="col-12 small text-warning-emphasis"><?= Html::e($nessunIntermediario) ?> <a href="/intermediario/index"><?= Html::e($azioni['intermediari']) ?></a></div><?php endif; ?>
        </div>
    </div>
    <?php require __DIR__ . '/../commonParts/pulsantiForm.php'; ?>
</form>
<?php require Layout::percorso('footer'); ?>

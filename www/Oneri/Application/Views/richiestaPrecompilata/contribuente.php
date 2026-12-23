<?php

use Telonio\Application\HelperClasses\Campo;
use Telonio\Application\HelperClasses\Html;
use Telonio\Application\HelperClasses\Layout;

$urlAnnulla = '/richiesta-precompilata/show/richiesta/' . $richiesta->id;

require Layout::percorso('header');
?>
<h1 class="h3 mb-1"><?= Html::e($pageTitle) ?></h1>
<p class="text-body-secondary"><?= Html::e($richiesta->modello->getLabel()) ?> <?= Html::e($richiesta->anno + 1) ?></p>
<p class="small text-body-secondary"><?= Html::e(sprintf($aiuto, $richiesta->anno - 1)) ?></p>

<form method="post" novalidate>
    <?php require __DIR__ . '/../commonParts/campiNascosti.php'; ?>
    <div class="card shadow-sm">
        <div class="card-body row g-3">
            <?= Campo::selezione('delegaPrecompilata', $campi['delega'], $formEntity, $errors, $deleghe, ['richiesto' => true, 'colonna' => 'col-12']) ?>
            <?= Campo::testo('redditoComplessivo', $campi['redditoComplessivo'], $formEntity, $errors, ['colonna' => 'col-md-4', 'attributi' => 'inputmode="numeric"']) ?>
            <?= Campo::testo('rigoDifferenza', $campi['rigoDifferenza'], $formEntity, $errors, ['colonna' => 'col-md-4', 'attributi' => 'inputmode="numeric"']) ?>
            <?= Campo::spunta('assenzaDichiarazione', $campi['assenzaDichiarazione'], $formEntity, $errors, ['colonna' => 'col-md-4']) ?>
        </div>
    </div>
    <?php require __DIR__ . '/../commonParts/pulsantiForm.php'; ?>
</form>
<?php require Layout::percorso('footer'); ?>

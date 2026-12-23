<?php

use Telonio\Application\HelperClasses\Html;

?>
<ul class="nav nav-pills mb-3">
    <li class="nav-item"><a class="nav-link <?= $sezioneOneri === 'contribuenti' ? 'active' : '' ?>" href="/contribuente-oneri/index"><i class="bi bi-people me-1"></i><?= Html::e($navContribuenti) ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $sezioneOneri === 'richieste' ? 'active' : '' ?>" href="/richiesta-precompilata/index"><i class="bi bi-send me-1"></i><?= Html::e($navRichieste) ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $sezioneOneri === 'importa' ? 'active' : '' ?>" href="/precompilata/importa"><i class="bi bi-cloud-arrow-down me-1"></i><?= Html::e($navImporta) ?></a></li>
</ul>

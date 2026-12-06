<?php

use Telonio\Application\HelperClasses\Html;
use Telonio\Application\HelperClasses\Risorsa;

?>
<!DOCTYPE html>
<html lang="it">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= Html::e($pageTitle) ?> · Telonio</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
        <link rel="stylesheet" href="<?= Html::e(Risorsa::url('/css/suite.css')) ?>">
<?php require __DIR__ . '/../layout/icone.php'; ?>
    </head>
    <body class="bg-dark">
        <div class="container login-wrapper d-flex align-items-center justify-content-center">
            <div class="card shadow-sm" style="width: 100%; max-width: 400px;">
                <div class="card-body p-4">
                    <h1 class="h4 mb-1"><i class="bi bi-lock-fill me-2 text-primary"></i><?= Html::e($titolo) ?></h1>
                    <p class="text-body-secondary small mb-4"><?= Html::e($utente->getNomeCompleto()) ?> · <span class="font-monospace"><?= Html::e($utente->username) ?></span></p>
                    <?php if ($errore === 'password'): ?>
                        <div class="alert alert-danger py-2 small"><?= Html::e(sprintf($messaggioPasswordErrata, $tentativiRimasti)) ?></div>
                    <?php elseif ($errore === 'csrf'): ?>
                        <div class="alert alert-danger py-2 small"><?= Html::e($messaggioCsrf) ?></div>
                    <?php endif; ?>
                    <form method="post" action="/blocco/sblocca">
                        <input type="hidden" name="<?= Html::e(\Config\CSRF_TOKEN_KEY) ?>" value="<?= Html::e($csrfToken) ?>">
                        <input type="text" class="d-none" name="username" value="<?= Html::e($utente->username) ?>" autocomplete="username" readonly tabindex="-1" aria-hidden="true">
                        <div class="mb-4">
                            <label for="password" class="form-label"><?= Html::e($etichettaPassword) ?></label>
                            <input type="password" class="form-control" id="password" name="<?= Html::e(\Config\AUTHENTICATION_PASSWORD_FIELD) ?>" autocomplete="current-password" required autofocus>
                        </div>
                        <button type="submit" class="btn btn-primary w-100"><?= Html::e($pulsanteSblocca) ?></button>
                    </form>
                    <form method="post" action="/auth/logout" class="mt-3 text-center">
                        <input type="hidden" name="<?= Html::e(\Config\CSRF_TOKEN_KEY) ?>" value="<?= Html::e($csrfToken) ?>">
                        <button type="submit" class="btn btn-link btn-sm"><?= Html::e($pulsanteEsci) ?></button>
                    </form>
                </div>
            </div>
        </div>
    </body>
</html>

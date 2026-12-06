<?php

use Telonio\Application\HelperClasses\Html;
use Telonio\Application\HelperClasses\Risorsa;

?>
<!DOCTYPE html>
<html lang="it">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= Html::e($pageTitle ?? 'Telonio') ?> · Telonio</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
        <link rel="stylesheet" href="<?= Html::e(Risorsa::url('/css/suite.css')) ?>">
<?php require __DIR__ . '/icone.php'; ?>
    </head>
    <body class="bg-body-tertiary" data-blocco-minuti="<?= Html::e($utente->bloccoInattivita->value) ?>" data-csrf="<?= Html::e($csrfToken) ?>" data-csrf-chiave="<?= Html::e(\Config\CSRF_TOKEN_KEY) ?>">
        <nav class="navbar navbar-expand navbar-dark bg-dark sticky-top suite-navbar">
            <div class="container-fluid">
                <button type="button" class="btn btn-link nav-link text-white d-lg-none me-2 px-1 py-0" data-bs-toggle="offcanvas" data-bs-target="#suite-menu" aria-controls="suite-menu" aria-label="Apri il menu"><i class="bi bi-list fs-4"></i></button>
                <a class="navbar-brand fw-semibold" href="/home/index"><i class="bi bi-grid-3x3-gap-fill me-2"></i>Telonio</a>
                <?php if ($utente->isAmministratore()): ?>
                    <a class="navbar-text text-white-50 text-decoration-none d-none d-md-inline" href="/studio/update"><i class="bi bi-building me-1"></i><?= Html::e($studio->denominazione) ?></a>
                <?php else: ?>
                    <span class="navbar-text text-white-50 d-none d-md-inline"><i class="bi bi-building me-1"></i><?= Html::e($studio->denominazione) ?></span>
                <?php endif; ?>
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <form method="post" action="/blocco/blocca" data-blocca>
                            <input type="hidden" name="<?= Html::e(\Config\CSRF_TOKEN_KEY) ?>" value="<?= Html::e($csrfToken) ?>">
                            <button type="submit" class="nav-link btn btn-link" title="Blocca la sessione (Ctrl+Alt+L)" aria-label="Blocca la sessione"><i class="bi bi-lock"></i></button>
                        </form>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-1"></i><span class="d-none d-sm-inline"><?= Html::e($utente->getNomeCompleto()) ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <span class="dropdown-item-text small text-body-secondary">
                                    <?= Html::e($utente->email) ?>
                                    <span class="d-block"><?= Html::e($utente->ruolo->getLabel()) ?></span>
                                </span>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="/profilo/update"><i class="bi bi-person-gear me-2"></i>Profilo personale</a></li>
                            <li><a class="dropdown-item" href="/profilo/password"><i class="bi bi-key me-2"></i>Cambio password</a></li>
                            <?php if ($utente->isAmministratore()): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="/studio/update"><i class="bi bi-building-gear me-2"></i>Dati dello studio</a></li>
                                <li><a class="dropdown-item" href="/utente/index"><i class="bi bi-people me-2"></i>Utenti dello studio</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="post" action="/auth/logout">
                                    <input type="hidden" name="<?= Html::e(\Config\CSRF_TOKEN_KEY) ?>" value="<?= Html::e($csrfToken) ?>">
                                    <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Esci</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </nav>
        <div class="d-flex suite-wrapper">
            <aside class="suite-sidebar">
                <div class="offcanvas-lg offcanvas-start suite-menu" tabindex="-1" id="suite-menu" aria-labelledby="suite-menu-titolo">
                    <div class="offcanvas-header bg-dark text-white">
                        <span class="offcanvas-title fw-semibold" id="suite-menu-titolo"><i class="bi bi-grid-3x3-gap-fill me-2"></i>Telonio</span>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#suite-menu" aria-label="Chiudi il menu"></button>
                    </div>
                    <div class="offcanvas-body p-0">
                        <nav class="nav flex-column p-2 w-100">
                            <span class="d-lg-none small text-body-secondary px-2 pb-2 mb-1 border-bottom"><i class="bi bi-building me-1"></i><?= Html::e($studio->denominazione) ?></span>
                            <a class="nav-link <?= $moduloAttivo === null ? 'active' : '' ?>" href="/home/index"><i class="bi bi-house me-2"></i>Scrivania</a>
                            <div class="suite-sidebar-title">Applicativi</div>
                            <?php foreach ($moduli as $modulo): ?>
                                <?php if ($modulo->isDisponibile()): ?>
                                    <a class="nav-link <?= $moduloAttivo === $modulo ? 'active' : '' ?>" href="<?= Html::e($modulo->getUrl()) ?>"><i class="bi <?= Html::e($modulo->getIcona()) ?> me-2"></i><?= Html::e($modulo->getLabel()) ?></a>
                                <?php else: ?>
                                    <span class="nav-link disabled" title="In arrivo"><i class="bi <?= Html::e($modulo->getIcona()) ?> me-2"></i><?= Html::e($modulo->getLabel()) ?></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </nav>
                    </div>
                </div>
            </aside>
            <main class="flex-grow-1 p-3 p-lg-4 suite-main">
                <?php if (empty($briciole) === false): ?>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb small mb-2">
                            <?php foreach ($briciole as $etichetta => $url): ?>
                                <?php if ($url === null): ?>
                                    <li class="breadcrumb-item active" aria-current="page"><?= Html::e($etichetta) ?></li>
                                <?php else: ?>
                                    <li class="breadcrumb-item"><a href="<?= Html::e($url) ?>"><?= Html::e($etichetta) ?></a></li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </ol>
                    </nav>
                <?php endif; ?>
                <?php foreach ($messaggiFlash as $messaggio): ?>
                    <div class="alert alert-<?= Html::e($messaggio['tipo']) ?> alert-dismissible fade show" role="alert">
                        <?= Html::e($messaggio['testo']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Chiudi"></button>
                    </div>
                <?php endforeach; ?>

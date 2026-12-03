<?php

use Telonio\Application\HelperClasses\Html;
use Telonio\Application\HelperClasses\Risorsa;
use Telonio\Application\HelperClasses\Versioni;

?>
                <footer class="suite-versione small text-body-secondary border-top mt-5 pt-2">
                    Telonio <?= Html::e(Versioni::getSuite() ?? '') ?>
                    <?php if (($moduloAttivo ?? null) !== null && $moduloAttivo->getVersione() !== null): ?>
                        · <?= Html::e($moduloAttivo->getLabel()) ?> <?= Html::e($moduloAttivo->getVersione()) ?>
                    <?php endif; ?>
                </footer>
            </main>
        </div>
        <div id="suite-blocco" class="suite-blocco d-none" role="dialog" aria-modal="true" aria-labelledby="suite-blocco-titolo">
            <div class="card shadow suite-blocco-scheda">
                <div class="card-body p-4">
                    <h2 id="suite-blocco-titolo" class="h5 mb-1"><i class="bi bi-lock-fill me-2 text-primary"></i>Telonio bloccato</h2>
                    <p class="text-body-secondary small mb-3"><?= Html::e($utente->getNomeCompleto()) ?> · <span class="font-monospace"><?= Html::e($utente->username) ?></span></p>
                    <form id="suite-blocco-form" novalidate>
                        <input type="text" class="d-none" name="username" value="<?= Html::e($utente->username) ?>" autocomplete="username" readonly tabindex="-1" aria-hidden="true">
                        <label for="suite-blocco-password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="suite-blocco-password" name="<?= Html::e(\Config\AUTHENTICATION_PASSWORD_FIELD) ?>" autocomplete="current-password" required>
                        <div id="suite-blocco-errore" class="text-danger small mt-2" role="alert"></div>
                        <button type="submit" class="btn btn-primary w-100 mt-3">Sblocca</button>
                    </form>
                    <form method="post" action="/auth/logout" class="mt-3 text-center">
                        <input type="hidden" name="<?= Html::e(\Config\CSRF_TOKEN_KEY) ?>" value="<?= Html::e($csrfToken) ?>">
                        <button type="submit" class="btn btn-link btn-sm">Esci e accedi con un altro utente</button>
                    </form>
                </div>
            </div>
        </div>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
        <script src="<?= Html::e(Risorsa::url('/javascript/suite.js')) ?>"></script>
        <script src="<?= Html::e(Risorsa::url('/javascript/blocco.js')) ?>"></script>
    </body>
</html>

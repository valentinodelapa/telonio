<?php

namespace Telonio\Application\Controllers;

use Telonio\Application\BaseClasses\SuiteController;
use Telonio\Application\Models\PasswordModel;
use Telonio\Application\Models\TokenAccessoModel;
use Telonio\Application\Models\UtenteModel;
use SismaFramework\Core\BaseClasses\BaseController;
use SismaFramework\Core\HelperClasses\Session;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Core\HttpClasses\Response;
use SismaFramework\Security\HttpClasses\Authentication;
use SismaFramework\Security\HttpClasses\RememberMeAuthentication;

class AuthController extends BaseController
{

    public function login(Request $request, Authentication $authentication, RememberMeAuthentication $accessoPersistente): Response
    {
        if (Session::hasItem(SuiteController::SESSIONE_UTENTE)) {
            return $this->router->redirect('home/index');
        }
        $accessoPersistente->setRememberMeModelInterface(new TokenAccessoModel($this->dataMapper));
        if (($authentication->isSubmitted() === false) && SuiteController::ripristinaAccesso($accessoPersistente, $this->dataMapper)) {
            return $this->router->redirect('home/index');
        }
        $this->vars['identificativo'] = '';
        $this->vars['ricordami'] = false;
        $this->vars['accessoFallito'] = false;
        if ($authentication->isSubmitted()) {
            $authentication->setAuthenticableModelInterface(new UtenteModel($this->dataMapper));
            $authentication->setPasswordModelInterface(new PasswordModel($this->dataMapper));
            if ($authentication->checkAuthenticable()) {
                $utente = $authentication->getAuthenticableInterface();
                SuiteController::avviaSessione($utente, $this->dataMapper);
                if ($accessoPersistente->isRememberMeRequested()) {
                    $accessoPersistente->remember($utente, $this->dataMapper);
                }
                return $this->router->redirect('home/index');
            }
            $this->vars['identificativo'] = (string) ($request->input[\Config\AUTHENTICATION_IDENTIFIER_FIELD] ?? '');
            $this->vars['ricordami'] = $accessoPersistente->isRememberMeRequested();
            $this->vars['accessoFallito'] = true;
        }
        $this->vars['csrfToken'] = SuiteController::getCsrfToken();
        return $this->render->generateView('auth/login', $this->vars);
    }

    public function logout(Request $request, RememberMeAuthentication $accessoPersistente): Response
    {
        $token = $request->input[\Config\CSRF_TOKEN_KEY] ?? null;
        if (($request->server['REQUEST_METHOD'] !== 'POST') || (is_string($token) === false) || (hash_equals(SuiteController::getCsrfToken(), $token) === false)) {
            return $this->router->redirect('home/index');
        }
        $accessoPersistente->setRememberMeModelInterface(new TokenAccessoModel($this->dataMapper));
        $accessoPersistente->forget($this->dataMapper);
        Session::end();
        return $this->router->redirect('auth/login');
    }
}

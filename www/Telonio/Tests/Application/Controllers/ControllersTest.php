<?php

namespace Telonio\Tests\Application\Controllers;

use Telonio\Application\BaseClasses\SuiteController;
use Telonio\Application\Controllers\AuthController;
use Telonio\Application\Controllers\HomeController;
use Telonio\Application\Controllers\ProfiloController;
use Telonio\Application\Controllers\StudioController;
use Telonio\Application\Controllers\UtenteController;
use Telonio\Application\Entities\Password;
use Telonio\Application\Enumerations\RuoloUtente;
use Telonio\Application\Enumerations\TempoBloccoInattivita;
use Telonio\Application\Exceptions\SessioneBloccataException;
use Telonio\Application\Exceptions\AutenticazioneRichiestaException;
use Telonio\Tests\SuiteTestCase;
use SismaFramework\Core\Exceptions\AccessDeniedException;
use SismaFramework\Core\HelperClasses\Encryptor;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Orm\HelperClasses\DataMapper;
use SismaFramework\Security\HttpClasses\Authentication;
use SismaFramework\Security\HttpClasses\RememberMeAuthentication;

class ControllersTest extends SuiteTestCase
{

    public function testSuiteControllerLanciaEccezioneSeNonAutenticato(): void
    {
        $this->catturaRenderERouter();
        $this->expectException(AutenticazioneRichiestaException::class);
        new HomeController($this->dataMapper);
    }

    public function testSuiteControllerLanciaEccezioneSeUtenteOStudioInattivo(): void
    {
        $this->catturaRenderERouter();
        $studioInattivo = $this->creaStudio(1, 'Studio', '01234560785', false);
        $utente = $this->creaUtente($studioInattivo);
        $this->autenticaUtente($utente);
        $this->testAdapter->accodaSelect([$utente]);

        try {
            new HomeController($this->dataMapper);
            $this->fail('Attesa AutenticazioneRichiestaException');
        } catch (AutenticazioneRichiestaException) {
            $this->assertArrayNotHasKey(SuiteController::SESSIONE_UTENTE, $_SESSION);
        }
    }

    public function testAuthControllerLoginELogout(): void
    {
        $stato = $this->catturaRenderERouter();
        $controller = new AuthController($this->dataMapper);

        // Già autenticato -> redirect a home/index
        $this->autenticaUtente();
        $controller->login($this->creaRequest([], [], [], 'GET'), $this->createStub(Authentication::class), $this->createStub(RememberMeAuthentication::class));
        $this->assertSame('home/index', $stato->redirectUrl);

        // Non autenticato, pagina di login con cookie dell'accesso persistente valido -> accesso ripristinato
        $_SESSION = [];
        $stato->redirectUrl = null;
        $utenteRicordato = $this->creaUtente();
        $accessoRipristinato = $this->createMock(RememberMeAuthentication::class);
        $accessoRipristinato->expects($this->once())->method('checkRememberMe')->willReturn(true);
        $accessoRipristinato->method('getAuthenticableInterface')->willReturn($utenteRicordato);
        $controller->login($this->creaRequest([], [], [], 'GET'), $this->createStub(Authentication::class), $accessoRipristinato);
        $this->assertSame('home/index', $stato->redirectUrl);
        $this->assertSame($utenteRicordato->id, $_SESSION[SuiteController::SESSIONE_UTENTE]);
        $this->assertNotNull($utenteRicordato->ultimoAccesso);

        // Non autenticato, form inviato e valido -> salva ultimoAccesso e imposta sessione
        $_SESSION = [];
        $utente = $this->creaUtente();
        $authValida = $this->createStub(Authentication::class);
        $authValida->method('isSubmitted')->willReturn(true);
        $authValida->method('checkAuthenticable')->willReturn(true);
        $authValida->method('getAuthenticableInterface')->willReturn($utente);

        $senzaRicordami = $this->createMock(RememberMeAuthentication::class);
        $senzaRicordami->expects($this->never())->method('checkRememberMe');
        $senzaRicordami->method('isRememberMeRequested')->willReturn(false);
        $senzaRicordami->expects($this->never())->method('remember');
        $controller->login($this->creaRequest(), $authValida, $senzaRicordami);
        $this->assertSame('home/index', $stato->redirectUrl);
        $this->assertSame($utente->id, $_SESSION[SuiteController::SESSIONE_UTENTE]);
        $this->assertNotNull($utente->ultimoAccesso);

        // Form valido con "Ricordami" -> token dell'accesso persistente per l'utente
        $_SESSION = [];
        $conRicordami = $this->createMock(RememberMeAuthentication::class);
        $conRicordami->method('isRememberMeRequested')->willReturn(true);
        $conRicordami->expects($this->once())->method('remember')->with($utente, $this->dataMapper);
        $controller->login($this->creaRequest([\Config\AUTHENTICATION_REMEMBER_ME_FIELD => '1']), $authValida, $conRicordami);
        $this->assertSame($utente->id, $_SESSION[SuiteController::SESSIONE_UTENTE]);

        // Non autenticato, accesso fallito -> render vista login con accessoFallito = true
        $_SESSION = [];
        $authFallita = $this->createStub(Authentication::class);
        $authFallita->method('isSubmitted')->willReturn(true);
        $authFallita->method('checkAuthenticable')->willReturn(false);

        $ricordamiRichiesto = $this->createStub(RememberMeAuthentication::class);
        $ricordamiRichiesto->method('isRememberMeRequested')->willReturn(true);
        $controller->login($this->creaRequest([\Config\AUTHENTICATION_IDENTIFIER_FIELD => 'mario']), $authFallita, $ricordamiRichiesto);
        $this->assertSame('auth/login', $stato->vista);
        $this->assertTrue($stato->vars['accessoFallito']);
        $this->assertSame('mario', $stato->vars['identificativo']);
        $this->assertTrue($stato->vars['ricordami']);

        // Logout con GET o token CSRF non valido -> redirect a home/index
        $this->autenticaUtente($utente);
        $logoutRifiutato = $this->createMock(RememberMeAuthentication::class);
        $logoutRifiutato->expects($this->never())->method('forget');
        $controller->logout($this->creaRequest([], [], [], 'GET'), $logoutRifiutato);
        $this->assertSame('home/index', $stato->redirectUrl);

        // Logout con POST e CSRF valido -> redirect a auth/login
        $this->autenticaUtente($utente);
        $logout = $this->createMock(RememberMeAuthentication::class);
        $logout->expects($this->once())->method('forget')->with($this->dataMapper);
        $controller->logout($this->creaRequest([], [], [], 'POST', true), $logout);
        $this->assertSame('auth/login', $stato->redirectUrl);
    }

    public function testHomeControllerIndex(): void
    {
        $stato = $this->catturaRenderERouter();
        $utente = $this->autenticaUtente();
        // Select per caricaUtente, conteggi dei RiepilogoScrivania dei moduli e scadenze (nessuna)
        $this->testAdapter->impostaSelectCallback(function (string $cmd) use ($utente) {
            if (str_contains($cmd, 'COUNT(')) {
                return \Telonio\Tests\TestResultSet::conteggio(0);
            }
            if (str_contains($cmd, 'FROM `utente`')) {
                return new \Telonio\Tests\TestResultSet([$utente]);
            }
            return new \Telonio\Tests\TestResultSet([]);
        });

        $controlloAggiornamenti = $this->createStub(\Telonio\Application\Services\Aggiornamenti\ControlloAggiornamenti::class);
        $disponibile = new \Telonio\Application\Services\Aggiornamenti\Release(\Telonio\Application\Services\Aggiornamenti\Versione::daTesto('0.10.0-alpha'),
                'v0.10.0-alpha', 'https://github.com/valentinodelapa/telonio/releases/tag/v0.10.0-alpha', '2026-11-02', 'https://example.org/a.zip', str_repeat('a', 64), null);
        $controlloAggiornamenti->method('verificaConCache')->willReturn($disponibile);
        $controlloAggiornamenti->method('getCanale')->willReturn(\Telonio\Application\Enumerations\CanaleAggiornamenti::alpha);
        $controller = new HomeController($this->dataMapper, null, $controlloAggiornamenti);
        $controller->index();

        $this->assertSame('home/index', $stato->vista);
        $this->assertSame($utente->isAmministratore() ? $disponibile : null, $stato->vars['aggiornamento']);
        $this->assertSame($utente, $stato->vars['utente']);
        $this->assertArrayHasKey('riepilogoModuli', $stato->vars);
        $this->assertSame(['Scadute' => 0, 'Entro 7 giorni' => 0, 'Entro 30 giorni' => 0], $stato->vars['riepilogoModuli']['GestioneStudio']);
    }

    public function testProfiloControllerUpdatePasswordECsrfInvalido(): void
    {
        $stato = $this->catturaRenderERouter();
        $utente = $this->autenticaUtente();

        // Update profilo valido
        $this->testAdapter->accodaSelect([$utente]);
        $controller = new ProfiloController($this->dataMapper);
        $controller->update($this->creaRequest([
            'cognome' => 'Bianchi',
            'nome' => 'Paolo',
            'email' => 'paolo.bianchi@studio.it',
            'bloccoInattivita' => '15',
        ]));
        $this->assertSame('profilo/update', $stato->redirectUrl);
        $this->assertSame('Bianchi', $utente->cognome);

        // Verifica che il messaggio flash venga estratto alla richiesta successiva e controllo CSRF
        $this->testAdapter->accodaSelect([$utente]);
        $controllerSuccessivo = new ProfiloController($this->dataMapper);
        $controllerSuccessivo->update($this->creaRequest([], [], [], 'GET', false));
        $this->assertSame('profilo/update', $stato->vista);
        $this->assertCount(1, $stato->vars['messaggiFlash']);
        $this->assertSame('Profilo aggiornato.', $stato->vars['messaggiFlash'][0]['testo']);

        // Cambio password valido
        $passwordAttuale = new Password($this->dataMapper);
        $passwordAttuale->utente = $utente;
        $passwordAttuale->password = Encryptor::getBlowfishHash('VecchiaPassword123');
        $this->testAdapter->accodaSelect([$passwordAttuale]);

        // revoca gli accessi persistenti e, se questo dispositivo era ricordato, gli dà un token nuovo
        $richiestaPassword = $this->creaRequest([
            'passwordAttuale' => 'VecchiaPassword123',
            'password' => 'NuovaPassword456',
            'confermaPassword' => 'NuovaPassword456',
        ]);
        $richiestaPassword->cookie = [\Config\REMEMBER_ME_COOKIE_NAME => 'abc123:def456'];
        $accessoPersistente = $this->createMock(RememberMeAuthentication::class);
        $accessoPersistente->expects($this->once())->method('forgetAll')->with($utente, $this->dataMapper);
        $accessoPersistente->expects($this->once())->method('remember')->with($utente, $this->dataMapper);
        $controllerSuccessivo->password($richiestaPassword, $accessoPersistente);
        $this->assertSame('profilo/update', $stato->redirectUrl);

        // Invio con CSRF non valido -> AccessDeniedException
        $this->expectException(AccessDeniedException::class);
        $controllerSuccessivo->update($this->creaRequest([
            'cognome' => 'Bianchi',
            'nome' => 'Paolo',
            'email' => 'paolo.bianchi@studio.it',
        ], [], [], 'POST', false));
    }

    public function testStudioControllerUpdate(): void
    {
        $stato = $this->catturaRenderERouter();
        $utente = $this->autenticaUtente();
        $this->testAdapter->accodaSelect([$utente]); // caricaUtente
        $this->testAdapter->accodaSelect([]); // esisteCodiceFiscale

        $controller = new StudioController($this->dataMapper);
        $controller->update($this->creaRequest([
            'denominazione' => 'Studio Aggiornato',
            'codiceFiscale' => '01234560785',
            'partitaIva' => '01234560785',
        ]));

        $this->assertSame('studio/update', $stato->redirectUrl);
        $this->assertSame('Studio Aggiornato', $utente->studio->denominazione);
    }

    public function testUtenteControllerIndexCreateUpdateEPassword(): void
    {
        $stato = $this->catturaRenderERouter();
        $admin = $this->autenticaUtente();
        $operatore = $this->creaUtente($admin->studio, RuoloUtente::operatore, 2, 'operatore1');

        // Index
        $this->testAdapter->accodaSelect([$admin]); // caricaUtente
        $this->testAdapter->accodaSelect([$admin, $operatore]); // getElenco
        $controller = new UtenteController($this->dataMapper);
        $controller->index();
        $this->assertSame('utente/index', $stato->vista);
        $this->assertCount(2, $stato->vars['utenti']);

        // Create valido
        $this->testAdapter->accodaSelect([]); // esisteUsername
        $controller->create($this->creaRequest([
            'username' => 'nuovo.op',
            'cognome' => 'Neri',
            'nome' => 'Sara',
            'email' => 'sara.neri@studio.it',
            'ruolo' => 'operatore',
            'attivo' => '1',
            'password' => 'PasswordSicura123',
            'confermaPassword' => 'PasswordSicura123',
        ]));
        $this->assertSame('utente/index', $stato->redirectUrl);

        // Update valido
        $this->testAdapter->accodaSelect([$operatore]); // esisteUsername (stesso utente)
        $this->testAdapter->accodaSelect([$admin]); // contaAmministratoriAttivi
        $controller->update($this->creaRequest([
            'username' => 'operatore1',
            'cognome' => 'Modificato',
            'nome' => 'Marco',
            'email' => 'marco@studio.it',
            'ruolo' => 'operatore',
            'attivo' => '1',
        ]), $operatore, $this->creaAccessoPersistenteNonRevocato());
        $this->assertSame('utente/index', $stato->redirectUrl);
        $this->assertSame('Modificato', $operatore->cognome);

        // Disattivazione -> revoca gli accessi persistenti dell'operatore
        $this->testAdapter->accodaSelect([$operatore]); // esisteUsername (stesso utente)
        $this->testAdapter->accodaSelect([$admin]); // contaAmministratoriAttivi
        $disattivazione = $this->createMock(RememberMeAuthentication::class);
        $disattivazione->expects($this->once())->method('forgetAll')->with($operatore, $this->dataMapper);
        $disattivazione->expects($this->never())->method('remember');
        $controller->update($this->creaRequest([
            'username' => 'operatore1',
            'cognome' => 'Modificato',
            'nome' => 'Marco',
            'email' => 'marco@studio.it',
            'ruolo' => 'operatore',
        ]), $operatore, $disattivazione);
        $this->assertSame('utente/index', $stato->redirectUrl);
        $this->assertFalse($operatore->attivo);

        // Reimposta password valido: revoca gli accessi persistenti dell'operatore, senza
        // dare un token nuovo al dispositivo dell'amministratore
        $richiestaPassword = $this->creaRequest([
            'password' => 'NuovaPassOperatore99',
            'confermaPassword' => 'NuovaPassOperatore99',
        ]);
        $richiestaPassword->cookie = [\Config\REMEMBER_ME_COOKIE_NAME => 'abc123:def456'];
        $reimpostazione = $this->createMock(RememberMeAuthentication::class);
        $reimpostazione->expects($this->once())->method('forgetAll')->with($operatore, $this->dataMapper);
        $reimpostazione->expects($this->never())->method('remember');
        $controller->password($richiestaPassword, $operatore, $reimpostazione);
        $this->assertSame('utente/index', $stato->redirectUrl);
    }

    private function creaAccessoPersistenteNonRevocato(): RememberMeAuthentication
    {
        $accessoPersistente = $this->createMock(RememberMeAuthentication::class);
        $accessoPersistente->expects($this->never())->method('forgetAll');
        return $accessoPersistente;
    }

    private function creaProfiloControllerConAccessoPersistente(RememberMeAuthentication $accessoPersistente): ProfiloController
    {
        return new class($this->dataMapper, $accessoPersistente) extends ProfiloController {

            public function __construct(DataMapper $dataMapper, private RememberMeAuthentication $accessoDiProva)
            {
                parent::__construct($dataMapper);
            }

            #[\Override]
            protected function creaAccessoPersistente(Request $request): RememberMeAuthentication
            {
                return $this->accessoDiProva;
            }
        };
    }

    public function testSuiteControllerRipristinaLAccessoDalCookieBloccatoConIlBloccoAttivo(): void
    {
        $this->catturaRenderERouter();
        $utente = $this->creaUtente();
        $this->assertTrue($utente->bloccoInattivita->isAttivo());
        $accessoPersistente = $this->createMock(RememberMeAuthentication::class);
        $accessoPersistente->expects($this->once())->method('checkRememberMe')->willReturn(true);
        $accessoPersistente->method('getAuthenticableInterface')->willReturn($utente);
        $this->testAdapter->accodaSelect([$utente]); // caricaUtente dopo il ripristino
        $_COOKIE[\Config\REMEMBER_ME_COOKIE_NAME] = 'abc123:def456';
        try {
            $this->creaProfiloControllerConAccessoPersistente($accessoPersistente);
            $this->fail('Attesa SessioneBloccataException');
        } catch (SessioneBloccataException) {
            $this->assertSame($utente->id, $_SESSION[SuiteController::SESSIONE_UTENTE]);
            $this->assertArrayHasKey(\Config\SESSION_LOCK_KEY, $_SESSION);
        } finally {
            unset($_COOKIE[\Config\REMEMBER_ME_COOKIE_NAME]);
        }
    }

    public function testSuiteControllerRipristinaLAccessoDalCookie(): void
    {
        $stato = $this->catturaRenderERouter();
        $utente = $this->creaUtente();
        $utente->bloccoInattivita = TempoBloccoInattivita::disattivato;
        $accessoPersistente = $this->createMock(RememberMeAuthentication::class);
        $accessoPersistente->expects($this->once())->method('checkRememberMe')->with($this->dataMapper)->willReturn(true);
        $accessoPersistente->method('getAuthenticableInterface')->willReturn($utente);
        $this->testAdapter->accodaSelect([$utente]); // caricaUtente dopo il ripristino
        $_COOKIE[\Config\REMEMBER_ME_COOKIE_NAME] = 'abc123:def456';
        try {
            $controller = $this->creaProfiloControllerConAccessoPersistente($accessoPersistente);
        } finally {
            unset($_COOKIE[\Config\REMEMBER_ME_COOKIE_NAME]);
        }
        $this->assertSame($utente->id, $_SESSION[SuiteController::SESSIONE_UTENTE]);
        $this->assertNotNull($utente->ultimoAccesso);
        $controller->update($this->creaRequest([], [], [], 'GET', false));
        $this->assertSame('profilo/update', $stato->vista);
        $this->assertSame($utente, $stato->vars['utente']);
    }

    public function testSuiteControllerConCookieNonValidoRichiedeLAccesso(): void
    {
        $this->catturaRenderERouter();
        $accessoPersistente = $this->createStub(RememberMeAuthentication::class);
        $accessoPersistente->method('checkRememberMe')->willReturn(false);
        $_COOKIE[\Config\REMEMBER_ME_COOKIE_NAME] = 'abc123:def456';
        try {
            $this->creaProfiloControllerConAccessoPersistente($accessoPersistente);
            $this->fail('Attesa AutenticazioneRichiestaException');
        } catch (AutenticazioneRichiestaException) {
            $this->assertArrayNotHasKey(SuiteController::SESSIONE_UTENTE, $_SESSION);
        } finally {
            unset($_COOKIE[\Config\REMEMBER_ME_COOKIE_NAME]);
        }
    }
}

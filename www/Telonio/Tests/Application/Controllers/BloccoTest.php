<?php

namespace Telonio\Tests\Application\Controllers;

use Telonio\Application\BaseClasses\SuiteController;
use Telonio\Application\Controllers\BloccoController;
use Telonio\Application\Controllers\ProfiloController;
use Telonio\Application\Entities\Password;
use Telonio\Application\Entities\Utente;
use Telonio\Application\Enumerations\TempoBloccoInattivita;
use Telonio\Application\Exceptions\AutenticazioneRichiestaException;
use Telonio\Application\Exceptions\SessioneBloccataException;
use Telonio\Application\HelperClasses\BloccoSessione;
use Telonio\Tests\SuiteTestCase;
use SismaFramework\Core\HelperClasses\Encryptor;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Security\HttpClasses\RememberMeAuthentication;
use SismaFramework\Security\HttpClasses\SessionLock;

/**
 * Blocco della sessione per inattività o a mano: regole comuni, controllo
 * delle aree riservate e azioni di BloccoController.
 */
class BloccoTest extends SuiteTestCase
{

    private array $serverOriginale;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->serverOriginale = $_SERVER;
    }

    #[\Override]
    protected function tearDown(): void
    {
        $_SERVER = $this->serverOriginale;
        parent::tearDown();
    }

    public function testTempoBloccoInattivita(): void
    {
        $this->assertSame(900, TempoBloccoInattivita::quindiciMinuti->getSecondi());
        $this->assertSame(0, TempoBloccoInattivita::disattivato->getSecondi());
        $this->assertFalse(TempoBloccoInattivita::disattivato->isAttivo());
        $this->assertTrue(TempoBloccoInattivita::cinqueMinuti->isAttivo());
        $this->assertSame(TempoBloccoInattivita::quindiciMinuti, (new Utente($this->dataMapper))->bloccoInattivita);
    }

    public function testPercorsoInterno(): void
    {
        $this->assertSame('/contabilita/index?anno=2026', BloccoSessione::percorsoInterno('/contabilita/index?anno=2026'));
        foreach (['//esempio.it/x', 'https://esempio.it/', '/\\esempio.it', "/a\r\nLocation: x", '/blocco/sblocca', 'relativo', '', null, ['/x']] as $percorso) {
            $this->assertSame('/home/index', BloccoSessione::percorsoInterno($percorso), var_export($percorso, true));
        }
    }

    public function testRichiestaFetch(): void
    {
        $request = $this->creaRequest([], [], [], 'GET');
        $this->assertFalse(BloccoSessione::isRichiestaFetch($request));
        $request->server['HTTP_X_REQUESTED_WITH'] = 'fetch';
        $this->assertTrue(BloccoSessione::isRichiestaFetch($request));
        $request->server = ['HTTP_ACCEPT' => 'application/json'];
        $this->assertTrue(BloccoSessione::isRichiestaFetch($request));
    }

    public function testAreaRiservataRegistraLAttivita(): void
    {
        $this->catturaRenderERouter();
        $utente = $this->autenticaUtente();
        $this->testAdapter->accodaSelect([$utente]);
        new ProfiloController($this->dataMapper);
        $this->assertEqualsWithDelta(time(), $_SESSION[\Config\SESSION_LOCK_LAST_ACTIVITY_KEY], 2);
        $this->assertArrayNotHasKey(\Config\SESSION_LOCK_KEY, $_SESSION);
    }

    public function testAreaRiservataBloccataPerInattivita(): void
    {
        $stato = $this->catturaRenderERouter();
        $utente = $this->autenticaUtente();
        $_SESSION[\Config\SESSION_LOCK_LAST_ACTIVITY_KEY] = time() - (16 * 60);
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/contabilita/index';
        $this->testAdapter->accodaSelect([$utente]);
        try {
            new ProfiloController($this->dataMapper);
            $this->fail('Attesa SessioneBloccataException');
        } catch (SessioneBloccataException $eccezione) {
            $this->assertArrayHasKey(\Config\SESSION_LOCK_KEY, $_SESSION);
            $this->assertSame('/contabilita/index', $_SESSION[BloccoSessione::SESSIONE_RITORNO]);
            $eccezione->redirect();
            $this->assertSame('blocco/sblocca', $stato->redirectUrl);
        }
    }

    public function testAreaRiservataBloccataSenzaInattivitaSeDisattivato(): void
    {
        $this->catturaRenderERouter();
        $utente = $this->creaUtente();
        $utente->bloccoInattivita = TempoBloccoInattivita::disattivato;
        $this->autenticaUtente($utente);
        $_SESSION[\Config\SESSION_LOCK_LAST_ACTIVITY_KEY] = time() - 86400;
        $this->testAdapter->accodaSelect([$utente]);
        new ProfiloController($this->dataMapper);
        $this->assertArrayNotHasKey(\Config\SESSION_LOCK_KEY, $_SESSION);
    }

    public function testChiamataFetchConSessioneBloccataRiceve423(): void
    {
        $stato = $this->catturaRenderERouter();
        $utente = $this->autenticaUtente();
        $_SESSION[\Config\SESSION_LOCK_KEY] = time();
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/anagrafica/soggetto/cerca';
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'fetch';
        $this->testAdapter->accodaSelect([$utente]);
        try {
            new ProfiloController($this->dataMapper);
            $this->fail('Attesa SessioneBloccataException');
        } catch (SessioneBloccataException $eccezione) {
            $this->assertArrayNotHasKey(BloccoSessione::SESSIONE_RITORNO, $_SESSION);
            $eccezione->redirect();
            $this->assertSame(['autenticato' => true, 'bloccato' => true], $stato->json);
        }
    }

    public function testBloccoOltreLaDurataMassimaChiudeLaSessione(): void
    {
        $this->catturaRenderERouter();
        $utente = $this->autenticaUtente();
        $_SESSION[\Config\SESSION_LOCK_KEY] = time() - BloccoSessione::DURATA_MASSIMA_SECONDI - 60;
        $this->testAdapter->accodaSelect([$utente]);
        try {
            new ProfiloController($this->dataMapper);
            $this->fail('Attesa AutenticazioneRichiestaException');
        } catch (AutenticazioneRichiestaException) {
            $this->assertArrayNotHasKey(SuiteController::SESSIONE_UTENTE, $_SESSION);
        }
    }

    private function creaRequestFetch(array $input = [], string $metodo = 'POST'): Request
    {
        $request = $this->creaRequest($input, [], [], $metodo);
        $request->server['HTTP_X_REQUESTED_WITH'] = 'fetch';
        return $request;
    }

    private function accodaPassword(Utente $utente, string $password = 'PasswordGiusta1'): void
    {
        $passwordUtente = new Password($this->dataMapper);
        $passwordUtente->utente = $utente;
        $passwordUtente->password = Encryptor::getBlowfishHash($password);
        $this->testAdapter->accodaSelect([$passwordUtente]);
    }

    public function testStatoSenzaUtente(): void
    {
        $stato = $this->catturaRenderERouter();
        (new BloccoController($this->dataMapper))->stato(new SessionLock($this->creaRequestFetch([], 'GET')));
        $this->assertSame(['autenticato' => false], $stato->json);
    }

    public function testAttivita(): void
    {
        $stato = $this->catturaRenderERouter();
        $utente = $this->autenticaUtente();
        $controller = new BloccoController($this->dataMapper);

        $senzaCsrf = $this->creaRequestFetch([\Config\CSRF_TOKEN_KEY => 'falso']);
        $controller->attivita($senzaCsrf, new SessionLock($senzaCsrf));
        $this->assertSame(['esito' => 'csrf'], $stato->json);

        $this->testAdapter->accodaSelect([$utente]);
        $request = $this->creaRequestFetch(['x' => '1']);
        $controller->attivita($request, new SessionLock($request));
        $this->assertSame(['autenticato' => true, 'bloccato' => false, 'minuti' => 15], $stato->json);
        $this->assertEqualsWithDelta(time(), $_SESSION[\Config\SESSION_LOCK_LAST_ACTIVITY_KEY], 2);

        // Da bloccata il segnale tiene viva la sessione ma non registra attività
        $_SESSION[\Config\SESSION_LOCK_KEY] = time();
        $_SESSION[\Config\SESSION_LOCK_LAST_ACTIVITY_KEY] = time() - 600;
        $this->testAdapter->accodaSelect([$utente]);
        $controller->attivita($request, new SessionLock($request));
        $this->assertTrue($stato->json['bloccato']);
        $this->assertLessThan(time() - 500, $_SESSION[\Config\SESSION_LOCK_LAST_ACTIVITY_KEY]);
    }

    public function testBloccaConBloccoAttivoMantieneIlRicordami(): void
    {
        $stato = $this->catturaRenderERouter();
        $utente = $this->autenticaUtente();
        $this->testAdapter->accodaSelect([$utente]);
        $request = $this->creaRequestFetch(['x' => '1']);
        $request->cookie = [\Config\REMEMBER_ME_COOKIE_NAME => 'abc:def'];
        $accessoPersistente = $this->createMock(RememberMeAuthentication::class);
        $accessoPersistente->expects($this->never())->method('forget');
        (new BloccoController($this->dataMapper))->blocca($request, new SessionLock($request), $accessoPersistente);
        $this->assertTrue($stato->json['bloccato']);
        $this->assertArrayHasKey(\Config\SESSION_LOCK_KEY, $_SESSION);
        $this->assertArrayNotHasKey(BloccoSessione::SESSIONE_RICORDATO, $_SESSION);
    }

    public function testBloccaConBloccoDisattivatoRevocaIlRicordami(): void
    {
        $this->catturaRenderERouter();
        $utente = $this->creaUtente();
        $utente->bloccoInattivita = TempoBloccoInattivita::disattivato;
        $this->autenticaUtente($utente);
        $this->testAdapter->accodaSelect([$utente]);
        $request = $this->creaRequestFetch(['x' => '1']);
        $request->cookie = [\Config\REMEMBER_ME_COOKIE_NAME => 'abc:def'];
        $accessoPersistente = $this->createMock(RememberMeAuthentication::class);
        $accessoPersistente->expects($this->once())->method('forget')->with($this->dataMapper);
        (new BloccoController($this->dataMapper))->blocca($request, new SessionLock($request), $accessoPersistente);
        $this->assertArrayHasKey(\Config\SESSION_LOCK_KEY, $_SESSION);
        $this->assertTrue($_SESSION[BloccoSessione::SESSIONE_RICORDATO]);
    }

    public function testBloccaDaPaginaSenzaCsrfNonBlocca(): void
    {
        $stato = $this->catturaRenderERouter();
        $utente = $this->autenticaUtente();
        $this->testAdapter->accodaSelect([$utente]);
        $request = $this->creaRequest([\Config\CSRF_TOKEN_KEY => 'falso']);
        (new BloccoController($this->dataMapper))->blocca($request, new SessionLock($request), $this->createStub(RememberMeAuthentication::class));
        $this->assertSame('home/index', $stato->redirectUrl);
        $this->assertArrayNotHasKey(\Config\SESSION_LOCK_KEY, $_SESSION);
    }

    public function testBloccaDaPaginaTornaDoveEra(): void
    {
        $stato = $this->catturaRenderERouter();
        $utente = $this->autenticaUtente();
        $this->testAdapter->accodaSelect([$utente]);
        $request = $this->creaRequest(['x' => '1']);
        $request->server['HTTP_REFERER'] = 'http://localhost/deleghe/index';
        (new BloccoController($this->dataMapper))->blocca($request, new SessionLock($request), $this->createStub(RememberMeAuthentication::class));
        $this->assertSame('blocco/sblocca', $stato->redirectUrl);
        $this->assertSame('/deleghe/index', $_SESSION[BloccoSessione::SESSIONE_RITORNO]);
    }

    public function testSbloccaPagina(): void
    {
        $stato = $this->catturaRenderERouter();
        $utente = $this->autenticaUtente();
        $_SESSION[\Config\SESSION_LOCK_KEY] = time();
        $this->testAdapter->accodaSelect([$utente]);
        $request = $this->creaRequest([], [], [], 'GET');
        (new BloccoController($this->dataMapper))->sblocca($request, new SessionLock($request), $this->createStub(RememberMeAuthentication::class));
        $this->assertSame('blocco/sblocca', $stato->vista);
        $this->assertNull($stato->vars['errore']);
        $this->assertSame(5, $stato->vars['tentativiRimasti']);
    }

    public function testSbloccaConPasswordErrataEPoiGiusta(): void
    {
        $stato = $this->catturaRenderERouter();
        $utente = $this->creaUtente();
        $utente->bloccoInattivita = TempoBloccoInattivita::disattivato;
        $this->autenticaUtente($utente);
        $_SESSION[\Config\SESSION_LOCK_KEY] = time();
        $_SESSION[BloccoSessione::SESSIONE_RICORDATO] = true;
        $controller = new BloccoController($this->dataMapper);

        $this->testAdapter->accodaSelect([$utente]);
        $this->accodaPassword($utente);
        $sbagliata = $this->creaRequestFetch([\Config\AUTHENTICATION_PASSWORD_FIELD => 'PasswordSbagliata']);
        $controller->sblocca($sbagliata, new SessionLock($sbagliata), $this->createStub(RememberMeAuthentication::class));
        $this->assertSame(['esito' => 'errata', 'tentativiRimasti' => 4], $stato->json);

        $this->testAdapter->accodaSelect([$utente]);
        $this->accodaPassword($utente);
        $giusta = $this->creaRequestFetch([\Config\AUTHENTICATION_PASSWORD_FIELD => 'PasswordGiusta1']);
        $accessoPersistente = $this->createMock(RememberMeAuthentication::class);
        $accessoPersistente->expects($this->once())->method('remember')->with($utente, $this->dataMapper);
        $controller->sblocca($giusta, new SessionLock($giusta), $accessoPersistente);
        $this->assertSame(['esito' => 'sbloccata'], $stato->json);
        $this->assertArrayNotHasKey(\Config\SESSION_LOCK_KEY, $_SESSION);
        $this->assertArrayNotHasKey(BloccoSessione::SESSIONE_RICORDATO, $_SESSION);
    }

    public function testSbloccaDaPaginaTornaAllaPaginaRichiesta(): void
    {
        $stato = $this->catturaRenderERouter();
        $utente = $this->autenticaUtente();
        $_SESSION[\Config\SESSION_LOCK_KEY] = time();
        $_SESSION[BloccoSessione::SESSIONE_RITORNO] = '/contabilita/index';
        $this->testAdapter->accodaSelect([$utente]);
        $this->accodaPassword($utente);
        $request = $this->creaRequest([\Config\AUTHENTICATION_PASSWORD_FIELD => 'PasswordGiusta1']);
        (new BloccoController($this->dataMapper))->sblocca($request, new SessionLock($request), $this->createStub(RememberMeAuthentication::class));
        $this->assertSame('contabilita/index', $stato->redirectUrl);
        $this->assertArrayNotHasKey(BloccoSessione::SESSIONE_RITORNO, $_SESSION);
    }

    public function testTentativiEsauritiChiudonoLaSessione(): void
    {
        $stato = $this->catturaRenderERouter();
        $utente = $this->autenticaUtente();
        $_SESSION[\Config\SESSION_LOCK_KEY] = time();
        $_SESSION[\Config\SESSION_LOCK_FAILED_ATTEMPTS_KEY] = 4;
        $this->testAdapter->accodaSelect([$utente]);
        $this->accodaPassword($utente);
        $request = $this->creaRequestFetch([\Config\AUTHENTICATION_PASSWORD_FIELD => 'PasswordSbagliata']);
        $accessoPersistente = $this->createMock(RememberMeAuthentication::class);
        $accessoPersistente->expects($this->once())->method('forget')->with($this->dataMapper);
        (new BloccoController($this->dataMapper))->sblocca($request, new SessionLock($request), $accessoPersistente);
        $this->assertSame(['esito' => 'uscita'], $stato->json);
    }

    public function testSbloccaConCsrfNonValido(): void
    {
        $stato = $this->catturaRenderERouter();
        $utente = $this->autenticaUtente();
        $_SESSION[\Config\SESSION_LOCK_KEY] = time();
        $this->testAdapter->accodaSelect([$utente]);
        $request = $this->creaRequest([\Config\CSRF_TOKEN_KEY => 'falso', \Config\AUTHENTICATION_PASSWORD_FIELD => 'PasswordGiusta1']);
        (new BloccoController($this->dataMapper))->sblocca($request, new SessionLock($request), $this->createStub(RememberMeAuthentication::class));
        $this->assertSame('blocco/sblocca', $stato->vista);
        $this->assertSame('csrf', $stato->vars['errore']);
        $this->assertArrayHasKey(\Config\SESSION_LOCK_KEY, $_SESSION);
        $this->assertSame(5, $stato->vars['tentativiRimasti']);
    }

    public function testSbloccaSessioneNonBloccata(): void
    {
        $stato = $this->catturaRenderERouter();
        $utente = $this->autenticaUtente();
        $this->testAdapter->accodaSelect([$utente]);
        $request = $this->creaRequest([], [], [], 'GET');
        (new BloccoController($this->dataMapper))->sblocca($request, new SessionLock($request), $this->createStub(RememberMeAuthentication::class));
        $this->assertSame('home/index', $stato->redirectUrl);
    }
}

<?php

declare(strict_types=1);

use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Session\Handlers\ArrayHandler;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\SilentMockSession;
use Config\Security;
use Config\Services;
use Config\Session as SessionConfig;

/**
 * Frente 2: Rotas públicas do Site, formulários com CSRF e exceção do Ancapsubot.
 *
 * @internal
 */
final class RotasPublicasSiteTest extends CIUnitTestCase
{
	use FeatureTestTrait;

	protected function setUp(): void
	{
		parent::setUp();

		$dbConfig = config('Database');
		$dbConfig->defaultGroup = 'default';
		$dbConfig->tests = $dbConfig->default;

		$sessionConfig = new SessionConfig();
		$mockSession = new SilentMockSession(new ArrayHandler($sessionConfig, '127.0.0.1'), $sessionConfig);
		$mockSession->setLogger(Services::logger());
		Services::injectMock('session', $mockSession);
	}

	/**
	 * @return array{header: string, token: string, cookieName: string}
	 */
	private function prepararCsrf(): array
	{
		$securityConfig = new Security();
		$token = Services::security()->getHash();
		$_COOKIE[$securityConfig->cookieName] = $token;

		return [
			'header' => $securityConfig->headerName,
			'token' => $token,
			'cookieName' => $securityConfig->cookieName,
		];
	}

	/**
	 * @dataProvider provedorPaginasPublicasGet
	 */
	public function testPaginasPublicasRespondem200EIncluemMetaCsrf(string $uri): void
	{
		$result = $this->get($uri);

		$result->assertStatus(200);
		$html = (string) $result->response()->getBody();
		$this->assertStringContainsString('name="csrf-header"', $html);
		$this->assertStringContainsString('name="csrf-token"', $html);
		$this->assertStringContainsString('public/js/csrf-ajax.js', $html);
	}

	public static function provedorPaginasPublicasGet(): array
	{
		return [
			'raiz' => ['/'],
			'site' => ['site'],
			'site index' => ['site/index'],
			'links' => ['links'],
			'noticias' => ['site/noticias'],
			'cadastre-se' => ['site/cadastre-se'],
			'esqueci-senha' => ['site/esqueci-senha'],
			'videos' => ['site/videos'],
			'contato' => ['site/contato'],
		];
	}

	/**
	 * @dataProvider provedorFormulariosPublicosPost
	 */
	public function testFormulariosPublicosRejeitamPostSemCsrf(string $uri): void
	{
		$this->expectException(SecurityException::class);
		$this->post($uri, []);
	}

	public static function provedorFormulariosPublicosPost(): array
	{
		return [
			'login' => ['site/login'],
			'contato' => ['site/contato'],
			'cadastre-se' => ['site/cadastre-se'],
			'esqueci-senha' => ['site/esqueci-senha'],
		];
	}

	public function testLoginPostComCsrfValidoPassaPeloFiltroERetornaValidacao(): void
	{
		$csrf = $this->prepararCsrf();

		$result = $this->withHeaders([
			$csrf['header'] => $csrf['token'],
			'X-Requested-With' => 'XMLHttpRequest',
		])->post('site/login', [
			'email' => '',
			'senha' => '',
		]);

		$result->assertStatus(200);
		$body = (string) $result->response()->getBody();
		$this->assertNotEmpty($body);
	}

	public function testContatoPostComCsrfValidoPassaPeloFiltro(): void
	{
		$csrf = $this->prepararCsrf();

		$result = $this->withHeaders([
			$csrf['header'] => $csrf['token'],
			'X-Requested-With' => 'XMLHttpRequest',
		])->post('site/contato', [
			'email' => 'invalido',
			'select-assunto' => '',
			'mensagem' => '',
		]);

		$result->assertStatus(200);
	}

	public function testAncapsubotPautaNaoExigeCsrf(): void
	{
		$result = $this->post('ancapsubot/pauta', []);

		$this->assertNotSame(403, $result->response()->getStatusCode());
	}
}

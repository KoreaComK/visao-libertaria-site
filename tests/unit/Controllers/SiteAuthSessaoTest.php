<?php

declare(strict_types=1);

use App\Controllers\Site;
use CodeIgniter\Session\Handlers\ArrayHandler;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Services;
use Config\Session as SessionConfig;
use Tests\Support\SilentMockSession;

/**
 * Helpers de autenticação/sessão em Site (sem alterar formato de senha).
 *
 * @internal
 */
final class SiteAuthSessaoTest extends CIUnitTestCase
{
	protected function setUp(): void
	{
		parent::setUp();

		$sessionConfig = new SessionConfig();
		$mockSession = new SilentMockSession(new ArrayHandler($sessionConfig, '127.0.0.1'), $sessionConfig);
		$mockSession->setLogger(Services::logger());
		Services::injectMock('session', $mockSession);
	}

	private function chamar(string $metodo, array $args = []): mixed
	{
		$controller = new Site();
		$ref = new \ReflectionMethod(Site::class, $metodo);
		$ref->setAccessible(true);

		return $ref->invokeArgs($controller, $args);
	}

	public function testGeraTokenConfirmacaoTem64Hex(): void
	{
		$token = $this->chamar('geraTokenConfirmacao');
		$this->assertIsString($token);
		$this->assertSame(64, strlen($token));
		$this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);

		$token2 = $this->chamar('geraTokenConfirmacao');
		$this->assertNotSame($token, $token2);
	}

	public function testUrlInternaSeguraAceitaPrefixoDoSite(): void
	{
		$base = rtrim(site_url(), '/');
		$urlOk = $base . '/colaboradores/perfil';
		$this->assertSame($urlOk, $this->chamar('urlInternaSegura', [$urlOk]));
		$this->assertSame($base, $this->chamar('urlInternaSegura', [$base]));
	}

	public function testUrlInternaSeguraRejeitaOpenRedirect(): void
	{
		$base = rtrim(site_url(), '/');
		$this->assertNull($this->chamar('urlInternaSegura', ['https://evil.com/?x=' . $base]));
		$this->assertNull($this->chamar('urlInternaSegura', [$base . '.evil.com/phish']));
		$this->assertNull($this->chamar('urlInternaSegura', ['']));
		$this->assertNull($this->chamar('urlInternaSegura', [null]));
	}
}

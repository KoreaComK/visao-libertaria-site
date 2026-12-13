<?php

declare(strict_types=1);

use App\Controllers\Colaboradores\Pautas;
use CodeIgniter\Session\Handlers\ArrayHandler;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Services;
use Config\Session as SessionConfig;
use Tests\Support\SilentMockSession;

/**
 * Cobertura anti-SSRF dos helpers privados de Pautas (URL de imagem).
 *
 * @internal
 */
final class PautasSsrfTest extends CIUnitTestCase
{
	protected function setUp(): void
	{
		parent::setUp();

		$sessionConfig = new SessionConfig();
		$mockSession = new SilentMockSession(new ArrayHandler($sessionConfig, '127.0.0.1'), $sessionConfig);
		$mockSession->setLogger(Services::logger());
		Services::injectMock('session', $mockSession);
	}

	private function chamar(string $metodo, array $args): mixed
	{
		$controller = new Pautas();
		$ref = new \ReflectionMethod(Pautas::class, $metodo);
		$ref->setAccessible(true);

		return $ref->invokeArgs($controller, $args);
	}

	public function testUrlImagemPermitidaRejeitaSsrf(): void
	{
		$this->assertNull($this->chamar('urlImagemPermitida', ['']));
		$this->assertNull($this->chamar('urlImagemPermitida', ['file:///etc/passwd']));
		$this->assertNull($this->chamar('urlImagemPermitida', ['ftp://exemplo.com/a.jpg']));
		$this->assertNull($this->chamar('urlImagemPermitida', ['http://127.0.0.1/secret.png']));
		$this->assertNull($this->chamar('urlImagemPermitida', ['http://localhost/admin.png']));
		$this->assertNull($this->chamar('urlImagemPermitida', ['http://192.168.0.1/img.png']));
		$this->assertNull($this->chamar('urlImagemPermitida', ['http://169.254.169.254/latest/meta-data/']));
	}

	public function testUrlImagemPermitidaAceitaUrlDoProprioSite(): void
	{
		$urlLocal = rtrim(base_url(), '/') . '/public/assets/imagem-default.png';
		$this->assertSame($urlLocal, $this->chamar('urlImagemPermitida', [$urlLocal]));
	}

	public function testCaminhoLocalDeUrlPublicaFicaRestritoAPublic(): void
	{
		$urlLocal = rtrim(base_url(), '/') . '/public/assets/avatars/1.png';
		$caminho = $this->chamar('caminhoLocalDeUrlPublica', [$urlLocal]);

		$this->assertIsString($caminho);
		$this->assertFileExists($caminho);
		$this->assertStringContainsString(
			DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR,
			$caminho
		);

		$urlFora = rtrim(base_url(), '/') . '/app/Config/Database.php';
		$this->assertNull($this->chamar('caminhoLocalDeUrlPublica', [$urlFora]));

		$urlInexistente = rtrim(base_url(), '/') . '/public/assets/nao-existe.png';
		$this->assertNull($this->chamar('caminhoLocalDeUrlPublica', [$urlInexistente]));
	}
}

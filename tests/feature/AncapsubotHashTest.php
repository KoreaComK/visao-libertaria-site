<?php

declare(strict_types=1);

use CodeIgniter\Session\Handlers\ArrayHandler;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Config\Session as SessionConfig;
use Tests\Support\SilentMockSession;

/**
 * Hash de acesso do Ancapsubot (comparação segura / rejeição).
 *
 * @internal
 */
final class AncapsubotHashTest extends CIUnitTestCase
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

	public function testFonteUsaHashEqualsNaComparacaoDoHash(): void
	{
		$fonte = (string) file_get_contents(ROOTPATH . 'app/Controllers/Ancapsubot.php');
		$this->assertStringContainsString('hash_equals(', $fonte);
		$this->assertStringContainsString('pauta_bot_hash', $fonte);
	}

	public function testPostSemHashRetornaFalha(): void
	{
		$result = $this->post('ancapsubot/pauta', [
			'titulo' => 'Titulo teste',
			'texto' => str_repeat('palavra ', 40),
			'link' => 'https://exemplo.invalid/noticia',
			'imagem' => 'https://exemplo.invalid/img.jpg',
			'twitterHandle' => 'alguem',
		]);

		$status = $result->response()->getStatusCode();
		$this->assertTrue(
			$status >= 400 && $status < 500,
			"Esperado 4xx sem hash; recebido {$status}"
		);
		$body = (string) $result->response()->getBody();
		$this->assertMatchesRegularExpression('/hash|Hash|acesso/i', $body);
	}

	public function testPostComHashInvalidaRetornaFalha(): void
	{
		$result = $this->post('ancapsubot/pauta', [
			'hash' => 'hash-invalida-de-teste-' . bin2hex(random_bytes(8)),
			'titulo' => 'Titulo teste',
			'texto' => str_repeat('palavra ', 40),
			'link' => 'https://exemplo.invalid/noticia-2',
			'imagem' => 'https://exemplo.invalid/img.jpg',
			'twitterHandle' => 'alguem',
		]);

		$status = $result->response()->getStatusCode();
		$this->assertTrue(
			$status >= 400 && $status < 500,
			"Esperado 4xx com hash inválida; recebido {$status}"
		);
		$body = (string) $result->response()->getBody();
		$this->assertMatchesRegularExpression('/hash|Hash|acesso|inválida|invalida/i', $body);
	}

	public function testRotaSoAceitaPost(): void
	{
		$fonteRotas = (string) file_get_contents(ROOTPATH . 'app/Config/Routes.php');
		$this->assertMatchesRegularExpression(
			"/ancapsubot['\"]?\s*,\s*['\"]pauta['\"]|ancapsubot\/pauta/",
			$fonteRotas
		);
		// GET não está registrado: o endpoint exige POST no controller.
		$fonteBot = (string) file_get_contents(ROOTPATH . 'app/Controllers/Ancapsubot.php');
		$this->assertStringContainsString("getMethod()", $fonteBot);
		$this->assertStringContainsString("'POST'", $fonteBot);
		$this->assertStringContainsString('Acesso proibido', $fonteBot);
	}
}

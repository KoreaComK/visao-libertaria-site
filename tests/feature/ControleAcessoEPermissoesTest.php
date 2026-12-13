<?php

declare(strict_types=1);

use App\Libraries\VerificaPermissao;
use CodeIgniter\Session\Handlers\ArrayHandler;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\SilentMockSession;
use Config\Services;
use Config\Session as SessionConfig;

/**
 * Frente 1: Controle de acesso (AuthCookieFilter) e permissões (VerificaPermissao).
 *
 * @internal
 */
final class ControleAcessoEPermissoesTest extends CIUnitTestCase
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

		unset($_COOKIE['hash']);
	}

	protected function tearDown(): void
	{
		unset($_COOKIE['hash']);
		parent::tearDown();
	}

	/**
	 * @dataProvider provedorRotasProtegidasParaAnonimo
	 */
	public function testVisitanteAnonimoERedirecionadoParaLogin(string $uri): void
	{
		$result = $this->get($uri);

		$result->assertRedirect();
		$redirectUrl = (string) $result->getRedirectUrl();
		$this->assertStringContainsString('site?openLogin=1', $redirectUrl);
	}

	public static function provedorRotasProtegidasParaAnonimo(): array
	{
		return [
			'perfil' => ['colaboradores/perfil'],
			'artigos dashboard' => ['colaboradores/artigos/dashboard'],
			'meus artigos' => ['colaboradores/artigos/meusArtigos'],
			'admin dashboard' => ['colaboradores/admin/dashboard'],
			'admin permissoes' => ['colaboradores/admin/permissoes'],
			'admin financeiro' => ['colaboradores/admin/financeiro'],
			'admin contatos' => ['colaboradores/admin/contatos'],
			'site logout' => ['site/logout'],
			'site excluir' => ['site/excluir'],
		];
	}

	public function testCookieHashAdulteradoOuComPayloadSqliNaoAutenticaERedireciona(): void
	{
		$_COOKIE['hash'] = base64_encode("' OR '1'='1' -- ");

		$result = $this->get('colaboradores/perfil');

		$result->assertRedirect();
		$this->assertStringContainsString('site?openLogin=1', (string) $result->getRedirectUrl());
		$this->assertFalse(Services::session()->has('colaboradores'));
	}

	public function testRotaPublicaComFiltroOpcionalNaoRedirecionaSemCookie(): void
	{
		$result = $this->get('site');
		$result->assertStatus(200);
	}

	public function testVerificaPermissaoUnicaPermitida(): void
	{
		Services::session()->set([
			'colaboradores' => [
				'id' => 1,
				'permissoes' => ['1', '2', '3'],
			],
		]);

		$verificador = new VerificaPermissao();
		$this->assertTrue($verificador->PermiteAcesso('2', null, true));
		$this->assertTrue($verificador->PermiteAcesso(3, null, true));
	}

	public function testVerificaPermissaoUnicaNegada(): void
	{
		Services::session()->set([
			'colaboradores' => [
				'id' => 1,
				'permissoes' => ['1', '2'],
			],
		]);

		$verificador = new VerificaPermissao();
		$this->assertFalse($verificador->PermiteAcesso('10', null, true));
		$this->assertFalse($verificador->PermiteAcesso(7, null, true));
	}

	public function testVerificaPermissaoComArrayDeCodigos(): void
	{
		Services::session()->set([
			'colaboradores' => [
				'id' => 1,
				'permissoes' => ['2', '5'],
			],
		]);

		$verificador = new VerificaPermissao();
		$this->assertTrue($verificador->PermiteAcesso(['8', '5', '10'], null, true));
		$this->assertFalse($verificador->PermiteAcesso(['8', '9', '10'], null, true));
	}
}

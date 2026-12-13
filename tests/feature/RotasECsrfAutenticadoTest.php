<?php

declare(strict_types=1);

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Session\Handlers\ArrayHandler;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\SilentMockSession;
use Config\Security;
use Config\Services;
use Config\Session as SessionConfig;

/**
 * Testes de rotas autenticadas e proteção CSRF global (sem alterar dados reais).
 *
 * @internal
 */
final class RotasECsrfAutenticadoTest extends CIUnitTestCase
{
	use FeatureTestTrait;

	/** @var array<string, mixed> */
	private array $sessaoColaborador = [];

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

		$colaboradorId = $this->buscarColaboradorValidoId();
		if ($colaboradorId === null) {
			$this->markTestSkipped('Nenhum colaborador disponível no banco para simular sessão autenticada.');
		}

		$this->sessaoColaborador = [
			'colaboradores' => [
				'id' => $colaboradorId,
				'nome' => 'Colaborador Teste',
				'email' => 'teste@local.invalid',
				'avatar' => '',
				'notificacoes' => 0,
				'notificacoes_cache_em' => time(),
				'permissoes' => ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12'],
			],
		];
	}

	private function buscarColaboradorValidoId(): ?int
	{
		try {
			$db = \Config\Database::connect('default');
			$row = $db->table('colaboradores')
				->select('id')
				->where('excluido', null)
				->limit(1)
				->get()
				->getRowArray();

			return isset($row['id']) ? (int) $row['id'] : null;
		} catch (\Throwable $e) {
			return null;
		}
	}

	/**
	 * @return array{header: string, token: string, cookieName: string}
	 */
	private function prepararCsrf(): array
	{
		$securityConfig = new Security();
		$security = Services::security();
		$token = $security->getHash();

		$_COOKIE[$securityConfig->cookieName] = $token;

		return [
			'header' => $securityConfig->headerName,
			'token' => $token,
			'cookieName' => $securityConfig->cookieName,
		];
	}

	/**
	 * @dataProvider provedorRotasGetAutenticadas
	 */
	public function testRotasGetAutenticadasRespondem200EIncluemMetaCsrf(string $uri): void
	{
		$result = $this->withSession($this->sessaoColaborador)->get($uri);

		$result->assertOK();
		$body = $result->getBody();
		$this->assertStringContainsString('meta name="csrf-header"', $body, "Meta csrf-header ausente em GET {$uri}");
		$this->assertStringContainsString('meta name="csrf-token"', $body, "Meta csrf-token ausente em GET {$uri}");
		$this->assertStringContainsString('public/js/csrf-ajax.js', $body, "Script csrf-ajax.js ausente em GET {$uri}");
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	public function provedorRotasGetAutenticadas(): array
	{
		return [
			'perfil' => ['colaboradores/perfil'],
			'pautas fechar' => ['colaboradores/pautas/fechar'],
			'pautas fechadas' => ['colaboradores/pautas/fechadas'],
			'artigos dashboard' => ['colaboradores/artigos/dashboard'],
			'meus artigos' => ['colaboradores/artigos/meusArtigos'],
			'artigos colaborar' => ['colaboradores/artigos/artigosColaborar'],
			'admin dashboard' => ['colaboradores/admin/dashboard'],
			'admin configuracoes' => ['colaboradores/admin/configuracoes'],
			'admin contatos' => ['colaboradores/admin/contatos'],
			'admin permissoes' => ['colaboradores/admin/permissoes'],
			'admin categorias' => ['colaboradores/admin/categorias'],
			'admin estaticas' => ['colaboradores/admin/estaticas'],
			'admin artigos' => ['colaboradores/admin/artigos'],
			'admin financeiro' => ['colaboradores/admin/financeiro'],
		];
	}

	/**
	 * @dataProvider provedorRotasMutacaoApenasPost
	 */
	public function testRotasMutacaoRejeitamGetCom404(string $uri): void
	{
		$this->expectException(PageNotFoundException::class);

		$this->withSession($this->sessaoColaborador)->get($uri);
	}

	/**
	 * @dataProvider provedorRotasMutacaoApenasPost
	 */
	public function testRotasPostAutenticadasSemCsrfSaoBloqueadas(string $uri): void
	{
		unset($_COOKIE[(new Security())->cookieName]);

		$this->expectException(SecurityException::class);

		$this->withSession($this->sessaoColaborador)
			->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
			->post($uri, []);
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	public function provedorRotasMutacaoApenasPost(): array
	{
		return [
			'pautas excluir' => ['colaboradores/pautas/excluir/id-inexistente-teste'],
			'artigos descartar' => ['colaboradores/artigos/descartar/id-inexistente-teste'],
			'artigos marcar' => ['colaboradores/artigos/marcar/id-inexistente-teste'],
			'artigos desmarcar' => ['colaboradores/artigos/desmarcar/id-inexistente-teste'],
			'admin contatos excluir' => ['colaboradores/admin/contatosExcluir/id-inexistente-teste'],
			'admin paginas excluir' => ['colaboradores/admin/paginasExcluir/id-inexistente-teste'],
			'admin categorias excluir' => ['colaboradores/admin/categoriasExcluir/999999999'],
			'admin categorias reativar' => ['colaboradores/admin/categoriasReativar/999999999'],
			'admin categorias desvincular' => ['colaboradores/admin/categoriasDesvincularPautas/999999999'],
		];
	}

	public function testPostAutenticadoComCsrfPassaPeloFiltroEChegaNoController(): void
	{
		$csrf = $this->prepararCsrf();

		$resContar = $this->withSession($this->sessaoColaborador)
			->withHeaders([
				'X-Requested-With' => 'XMLHttpRequest',
				$csrf['header'] => $csrf['token'],
			])
			->post('colaboradores/artigos/contarPalavrasTexto', [
				'texto' => 'um dois tres quatro cinco',
			]);

		$resContar->assertOK();
		$jsonContar = json_decode((string) $resContar->getJSON(), true);
		$this->assertIsArray($jsonContar);
		$this->assertSame(5, (int) ($jsonContar['palavras'] ?? $jsonContar['parametros']['palavras'] ?? 0));

		$resUrl = $this->withSession($this->sessaoColaborador)
			->withHeaders([
				'X-Requested-With' => 'XMLHttpRequest',
				$csrf['header'] => $csrf['token'],
			])
			->post('colaboradores/admin/geraUrlAmigavel', [
				'titulo' => 'Teste de Rota Segura',
			]);

		$resUrl->assertOK();
		$this->assertStringContainsString('teste-de-rota-segura', (string) $resUrl->getBody());
	}

	public function testPostMutacaoConvertidaComCsrfChegaAoControllerSem403(): void
	{
		$csrf = $this->prepararCsrf();

		$res = $this->withSession($this->sessaoColaborador)
			->withHeaders([
				'X-Requested-With' => 'XMLHttpRequest',
				$csrf['header'] => $csrf['token'],
			])
			->post('colaboradores/artigos/descartar/id-inexistente-teste-999999', []);

		$res->assertOK();
		$json = json_decode((string) $res->getJSON(), true);
		$this->assertIsArray($json);
		$this->assertFalse((bool) ($json['status'] ?? true));
	}
}

<?php

declare(strict_types=1);

use App\Models\PautasCurtidasModel;
use CodeIgniter\Session\Handlers\ArrayHandler;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\SilentMockSession;
use Config\Security;
use Config\Services;
use Config\Session as SessionConfig;

/**
 * Frente 4: Fluxos críticos de colaboradores (sem alterar dados reais do banco).
 *
 * @internal
 */
final class FluxosColaboradoresTest extends CIUnitTestCase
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
			$this->markTestSkipped('Nenhum colaborador disponível no banco.');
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
		$db = \Config\Database::connect('default');
		$row = $db->table('colaboradores')
			->select('id')
			->where('excluido', null)
			->limit(1)
			->get()
			->getRowArray();

		return isset($row['id']) ? (int) $row['id'] : null;
	}

	/**
	 * @return array{header: string, token: string}
	 */
	private function prepararCsrf(): array
	{
		$securityConfig = new Security();
		$token = Services::security()->getHash();
		$_COOKIE[$securityConfig->cookieName] = $token;

		return [
			'header' => $securityConfig->headerName,
			'token' => $token,
		];
	}

	public function testArtigosListIgnoraFaseProducaoForaDaWhitelistSemErroSql(): void
	{
		$result = $this->withSession($this->sessaoColaborador)
			->get('colaboradores/artigos/artigosList?texto=&fase_producao=&fase_producao_colaborador=' . urlencode("A' OR 1=1 --"));

		$result->assertStatus(200);
	}

	public function testArtigosListAceitaFaseProducaoValidaDaWhitelist(): void
	{
		$result = $this->withSession($this->sessaoColaborador)
			->get('colaboradores/artigos/artigosList?texto=&fase_producao=&fase_producao_colaborador=A');

		$result->assertStatus(200);
	}

	public function testAdminPermissoesRejeitaIdsInvalidosSemAlterarBanco(): void
	{
		$csrf = $this->prepararCsrf();

		$result = $this->withSession($this->sessaoColaborador)
			->withHeaders([
				$csrf['header'] => $csrf['token'],
				'X-Requested-With' => 'XMLHttpRequest',
			])
			->post('colaboradores/admin/permissoes', [
				'colaborador' => '0',
				'atribuicoes' => ['abc', '-1'],
			]);

		$result->assertStatus(200);
	}

	public function testVerificaPautaCadastradaComLinkInexistenteRetornaJson(): void
	{
		$csrf = $this->prepararCsrf();

		$result = $this->withSession($this->sessaoColaborador)
			->withHeaders([
				$csrf['header'] => $csrf['token'],
				'X-Requested-With' => 'XMLHttpRequest',
			])
			->post('colaboradores/pautas/verificaPautaCadastrada', [
				'link' => 'https://exemplo.invalid/noticia-inexistente-teste-' . time(),
			]);

		$result->assertStatus(200);
		$json = json_decode((string) $result->response()->getBody(), true);
		$this->assertIsArray($json);
		$this->assertArrayHasKey('status', $json);
	}

	public function testPerfilRecadosMaisRetornaJsonEstruturado(): void
	{
		$result = $this->withSession($this->sessaoColaborador)
			->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
			->get('colaboradores/perfil/recadosMais?pagina=1');

		$result->assertStatus(200);
		$json = json_decode((string) $result->response()->getBody(), true);
		$this->assertIsArray($json);
		$this->assertArrayHasKey('html', $json);
	}

	public function testPautasCurtidasModelListarQuemCurtiuComPautaInexistente(): void
	{
		$model = new PautasCurtidasModel();
		$lista = $model->listarQuemCurtiu('id-inexistente-teste-999999');

		$this->assertIsArray($lista);
		$this->assertCount(0, $lista);
	}
}

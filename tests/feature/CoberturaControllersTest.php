<?php

declare(strict_types=1);

use App\Models\ArtigosModel;
use App\Models\PautasModel;
use CodeIgniter\Session\Handlers\ArrayHandler;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\SilentMockSession;
use Config\Security;
use Config\Services;
use Config\Session as SessionConfig;

/**
 * Cobertura ampliada dos controllers (Admin, Artigos, Pautas).
 * - Roda apenas em ENVIRONMENT === 'testing'.
 * - Cria seus próprios registros temporários ([TESTE_AUTO]) e os remove no tearDown().
 *
 * @internal
 */
final class CoberturaControllersTest extends CIUnitTestCase
{
	use FeatureTestTrait;

	private int $colaboradorId = 0;

	/** @var array<string, mixed> */
	private array $sessaoColaborador = [];

	/** @var list<string> */
	private array $pautasCriadas = [];

	/** @var list<string> */
	private array $artigosCriados = [];

	protected function setUp(): void
	{
		parent::setUp();

		if (ENVIRONMENT !== 'testing') {
			$this->markTestSkipped('Executa apenas em ambiente testing.');
		}

		$dbConfig = config('Database');
		$dbConfig->defaultGroup = 'default';
		$dbConfig->tests = $dbConfig->default;

		$sessionConfig = new SessionConfig();
		$mockSession = new SilentMockSession(new ArrayHandler($sessionConfig, '127.0.0.1'), $sessionConfig);
		$mockSession->setLogger(Services::logger());
		Services::injectMock('session', $mockSession);

		$db = \Config\Database::connect('default');
		$row = $db->table('colaboradores')
			->select('id')
			->where('excluido', null)
			->limit(1)
			->get()
			->getRowArray();

		if (! isset($row['id'])) {
			$this->markTestSkipped('Nenhum colaborador disponível no banco.');
		}

		$this->colaboradorId = (int) $row['id'];
		$this->sessaoColaborador = [
			'colaboradores' => [
				'id' => $this->colaboradorId,
				'nome' => 'Colaborador Teste',
				'email' => 'teste@local.invalid',
				'avatar' => '',
				'notificacoes' => 0,
				'notificacoes_cache_em' => time(),
				'permissoes' => ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12'],
			],
		];

		Services::session()->set($this->sessaoColaborador);
	}

	protected function tearDown(): void
	{
		$db = \Config\Database::connect('default');

		foreach ($this->pautasCriadas as $pautaId) {
			$db->table('pautas_curtidas')->where('pautas_id', $pautaId)->delete();
			$db->table('pautas_comentarios')->where('pautas_id', $pautaId)->delete();
			$db->table('colaboradores_notificacoes')->where('id_objeto', $pautaId)->delete();
			$db->table('pautas')->where('id', $pautaId)->delete();
		}

		foreach ($this->artigosCriados as $artigoId) {
			$db->table('artigos_comentarios')->where('artigos_id', $artigoId)->delete();
			$db->table('artigos_historicos')->where('artigos_id', $artigoId)->delete();
			$db->table('colaboradores_notificacoes')->where('id_objeto', $artigoId)->delete();
			$db->table('artigos')->where('id', $artigoId)->delete();
		}

		$this->pautasCriadas = [];
		$this->artigosCriados = [];

		parent::tearDown();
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

	/**
	 * @dataProvider provedorRotasGetAdminPautasArtigos
	 */
	public function testRotasGetAutenticadasRespondem200(string $uri): void
	{
		$result = $this->withSession($this->sessaoColaborador)->get($uri);
		$result->assertStatus(200);
	}

	public static function provedorRotasGetAdminPautasArtigos(): array
	{
		return [
			'admin configuracoes' => ['colaboradores/admin/configuracoes'],
			'admin contatosList' => ['colaboradores/admin/contatosList'],
			'admin layout' => ['colaboradores/admin/layout'],
			'admin regras' => ['colaboradores/admin/regras'],
			'admin permissoesList' => ['colaboradores/admin/permissoesList?apelido=&email=&atribuicao=&status=A'],
			'admin historico' => ['colaboradores/admin/historico?apelido='],
			'admin pagamentosList' => ['colaboradores/admin/pagamentosList'],
			'admin estaticas' => ['colaboradores/admin/estaticas'],
			'admin estaticasList' => ['colaboradores/admin/estaticasList'],
			'admin categorias' => ['colaboradores/admin/categorias'],
			'admin categoriasList' => ['colaboradores/admin/categoriasList'],
			'admin artigos' => ['colaboradores/admin/artigos'],
			'pautas reservadas resumo' => ['colaboradores/pautas/pautasReservadasResumo'],
			'pautas fechadas list' => ['colaboradores/pautas/pautasFechadasList'],
			'artigos meusArtigosList' => ['colaboradores/artigos/meusArtigosList'],
			'artigos artigosColaborarList' => ['colaboradores/artigos/artigosColaborarList'],
			'artigos artigosProduzindo' => ['colaboradores/artigos/artigosProduzindo'],
		];
	}

	public function testAcoesControllerEmPautaTemporaria(): void
	{
		$pautasModel = new PautasModel();
		$pautaId = $pautasModel->getNovaUUID();
		$this->pautasCriadas[] = $pautaId;

		$pautasModel->insert([
			'id' => $pautaId,
			'colaboradores_id' => $this->colaboradorId,
			'link' => 'https://teste-auto.invalid/ctrl-pauta-' . $pautaId,
			'titulo' => '[TESTE_AUTO] Pauta Controller',
			'texto' => 'Texto de pauta temporária para teste de controller.',
			'imagem' => 'https://teste-auto.invalid/img.jpg',
			'criado' => $pautasModel->getNow(),
			'atualizado' => $pautasModel->getNow(),
		]);

		$det = $this->withSession($this->sessaoColaborador)->get('colaboradores/pautas/detalhamento/' . $pautaId);
		$det->assertStatus(200);

		$com = $this->withSession($this->sessaoColaborador)->get('colaboradores/pautas/comentarios/' . $pautaId);
		$com->assertStatus(200);

		$csrf = $this->prepararCsrf();
		$curtir = $this->withSession($this->sessaoColaborador)
			->withHeaders([$csrf['header'] => $csrf['token'], 'X-Requested-With' => 'XMLHttpRequest'])
			->post('colaboradores/pautas/curtir/' . $pautaId);
		// Auto-curtida na própria pauta é bloqueada com 403
		$curtir->assertStatus(403);
	}

	public function testAcoesControllerEmArtigoTemporario(): void
	{
		$artigosModel = new ArtigosModel();
		$artigoId = $artigosModel->getNovaUUID();
		$this->artigosCriados[] = $artigoId;

		$artigosModel->insert([
			'id' => $artigoId,
			'link' => 'https://teste-auto.invalid/ctrl-artigo-' . $artigoId,
			'titulo' => '[TESTE_AUTO] Artigo Controller',
			'gancho' => 'Gancho de teste.',
			'texto' => 'Texto do artigo temporário para teste de controller.',
			'referencias' => 'https://teste-auto.invalid/ref',
			'fase_producao_id' => 1,
			'escrito_colaboradores_id' => $this->colaboradorId,
			'criado' => $artigosModel->getNow(),
			'atualizado' => $artigosModel->getNow(),
		]);

		$det = $this->withSession($this->sessaoColaborador)->get('colaboradores/artigos/detalhamento/' . $artigoId);
		$det->assertStatus(200);

		$com = $this->withSession($this->sessaoColaborador)->get('colaboradores/artigos/comentarios/' . $artigoId);
		$com->assertStatus(200);

		$hist = $this->withSession($this->sessaoColaborador)->get('colaboradores/artigos/historicos/' . $artigoId);
		$hist->assertStatus(200);

		$json = $this->withSession($this->sessaoColaborador)->get('colaboradores/artigos/buscaArtigoJSON/' . $artigoId);
		$json->assertStatus(200);

		$csrf = $this->prepararCsrf();
		$marcar = $this->withSession($this->sessaoColaborador)
			->withHeaders([$csrf['header'] => $csrf['token'], 'X-Requested-With' => 'XMLHttpRequest'])
			->post('colaboradores/artigos/marcar/' . $artigoId);
		$marcar->assertStatus(200);

		$desmarcar = $this->withSession($this->sessaoColaborador)
			->withHeaders([$csrf['header'] => $csrf['token'], 'X-Requested-With' => 'XMLHttpRequest'])
			->post('colaboradores/artigos/desmarcar/' . $artigoId);
		$desmarcar->assertStatus(200);
	}
}

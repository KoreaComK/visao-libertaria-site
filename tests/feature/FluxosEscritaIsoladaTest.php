<?php

declare(strict_types=1);

use App\Libraries\ArtigosMarcacao;
use App\Libraries\ColaboradoresNotificacoes;
use App\Models\ArtigosComentariosModel;
use App\Models\ArtigosHistoricosModel;
use App\Models\ArtigosModel;
use App\Models\CategoriasModel;
use App\Models\ColaboradoresNotificacoesModel;
use App\Models\PautasComentariosModel;
use App\Models\PautasCurtidasModel;
use App\Models\PautasModel;
use CodeIgniter\Session\Handlers\ArrayHandler;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\SilentMockSession;
use Config\Security;
use Config\Services;
use Config\Session as SessionConfig;

/**
 * Testes de fluxos com escrita isolada:
 * - Roda APENAS em ENVIRONMENT === 'testing' (nunca em produção).
 * - Cria seus próprios registros temporários ([TESTE_AUTO]) e os remove no tearDown(),
 *   sem alterar nenhum registro pré-existente no banco.
 *
 * @internal
 */
final class FluxosEscritaIsoladaTest extends CIUnitTestCase
{
	use FeatureTestTrait;

	private int $colaboradorId = 0;

	/** @var array<string, mixed> */
	private array $sessaoColaborador = [];

	/** @var list<string> */
	private array $pautasCriadas = [];

	/** @var list<string> */
	private array $artigosCriados = [];

	/** @var list<int> */
	private array $categoriasCriadas = [];

	/** @var list<string> */
	private array $notificacoesCriadasPorObjeto = [];

	protected function setUp(): void
	{
		parent::setUp();

		if (ENVIRONMENT !== 'testing') {
			$this->markTestSkipped('Testes de escrita isolada só executam em ambiente testing.');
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

		foreach ($this->notificacoesCriadasPorObjeto as $idObjeto) {
			$db->table('colaboradores_notificacoes')->where('id_objeto', $idObjeto)->delete();
		}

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

		foreach ($this->categoriasCriadas as $catId) {
			$db->table('categorias')->where('id', $catId)->delete();
		}

		$this->pautasCriadas = [];
		$this->artigosCriados = [];
		$this->categoriasCriadas = [];
		$this->notificacoesCriadasPorObjeto = [];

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

	public function testCicloCompletoDePautaCurtidaComentarioNotificacaoEResumo(): void
	{
		$pautasModel = new PautasModel();
		$curtidasModel = new PautasCurtidasModel();
		$comentariosModel = new PautasComentariosModel();

		$pautaId = $pautasModel->getNovaUUID();
		$this->pautasCriadas[] = $pautaId;
		$this->notificacoesCriadasPorObjeto[] = $pautaId;

		$link = 'https://teste-auto.invalid/pauta-' . $pautaId;
		$pautasModel->insert([
			'id' => $pautaId,
			'colaboradores_id' => $this->colaboradorId,
			'link' => $link,
			'titulo' => '[TESTE_AUTO] Pauta temporária de teste',
			'texto' => 'Texto de teste automatizado para validar pauta, curtidas e comentários.',
			'imagem' => 'https://teste-auto.invalid/img.jpg',
			'criado' => $pautasModel->getNow(),
			'atualizado' => $pautasModel->getNow(),
		]);

		// Verifica que isPautaCadastrada encontra a pauta criada
		$this->assertGreaterThan(0, (int) $pautasModel->isPautaCadastrada($link));

		// Notificação própria ("Você postou a pauta ...")
		$notifLib = new ColaboradoresNotificacoes();
		$notifLib->cadastraNotificacao(
			$this->colaboradorId,
			'postou',
			'pautas',
			'Você postou a pauta',
			$pautaId,
			false,
			true
		);

		$notifModel = new ColaboradoresNotificacoesModel();
		$notifs = $notifModel->where('id_objeto', $pautaId)->findAll();
		$this->assertNotEmpty($notifs);

		// Curtir pauta e listar quem curtiu
		$curtidasModel->insert([
			'pautas_id' => $pautaId,
			'colaboradores_id' => $this->colaboradorId,
			'criado' => $pautasModel->getNow(),
		]);
		$quemCurtiu = $curtidasModel->listarQuemCurtiu($pautaId);
		$this->assertCount(1, $quemCurtiu);

		// Comentar na pauta
		$comentarioId = $comentariosModel->getNovaUUID();
		$comentariosModel->insert([
			'id' => $comentarioId,
			'pautas_id' => $pautaId,
			'colaboradores_id' => $this->colaboradorId,
			'comentario' => '[TESTE_AUTO] Comentário de teste na pauta',
			'criado' => $pautasModel->getNow(),
			'atualizado' => $pautasModel->getNow(),
		]);

		// Consultar resumo da pauta via controller autenticado
		$resumo = $this->withSession($this->sessaoColaborador)
			->get('colaboradores/pautas/resumo/' . $pautaId);
		$resumo->assertStatus(200);
		$htmlResumo = (string) $resumo->response()->getBody();
		$this->assertStringContainsString('[TESTE_AUTO] Pauta temporária de teste', $htmlResumo);
		$this->assertStringContainsString('[TESTE_AUTO] Comentário de teste na pauta', $htmlResumo);
	}

	public function testCicloCompletoDeArtigoMarcacaoEComentario(): void
	{
		$artigosModel = new ArtigosModel();
		$comentariosModel = new ArtigosComentariosModel();

		$artigoId = $artigosModel->getNovaUUID();
		$this->artigosCriados[] = $artigoId;

		$artigosModel->insert([
			'id' => $artigoId,
			'link' => 'https://teste-auto.invalid/artigo-' . $artigoId,
			'titulo' => '[TESTE_AUTO] Artigo temporário de teste',
			'gancho' => 'Gancho de teste automatizado.',
			'texto' => 'Corpo do artigo temporário criado apenas durante o teste automatizado.',
			'referencias' => 'https://teste-auto.invalid/ref',
			'fase_producao_id' => 1,
			'escrito_colaboradores_id' => $this->colaboradorId,
			'criado' => $artigosModel->getNow(),
			'atualizado' => $artigosModel->getNow(),
		]);

		// Marcar e desmarcar artigo via ArtigosMarcacao
		$marcacao = new ArtigosMarcacao();
		$this->assertTrue((bool) $marcacao->marcarArtigo($artigoId, $this->colaboradorId, false));

		$artigoMarcado = $artigosModel->find($artigoId);
		$this->assertSame((string) $this->colaboradorId, (string) $artigoMarcado['marcado_colaboradores_id']);

		$this->assertTrue((bool) $marcacao->desmarcarArtigo($artigoId));
		$artigoDesmarcado = $artigosModel->find($artigoId);
		$this->assertNull($artigoDesmarcado['marcado_colaboradores_id']);

		// Inserir e consultar comentário
		$comentariosModel->insert([
			'id' => $comentariosModel->getNovaUUID(),
			'artigos_id' => $artigoId,
			'colaboradores_id' => $this->colaboradorId,
			'comentario' => '[TESTE_AUTO] Comentário no artigo',
			'criado' => $artigosModel->getNow(),
			'atualizado' => $artigosModel->getNow(),
		]);

		$comentarios = $comentariosModel->getComentarios($artigoId);
		$this->assertCount(1, $comentarios);
		$this->assertSame('[TESTE_AUTO] Comentário no artigo', $comentarios[0]['comentario']);
	}

	public function testCicloDeCategoriaTemporaria(): void
	{
		$categoriasModel = new CategoriasModel();
		$nome = '[TESTE_AUTO] Cat ' . substr(md5((string) microtime(true)), 0, 8);

		$agora = date('Y-m-d H:i:s');
		$id = $categoriasModel->insert([
			'nome' => $nome,
			'criado' => $agora,
			'atualizado' => $agora,
		]);
		$this->assertNotFalse($id);
		$this->categoriasCriadas[] = (int) $id;

		$encontrada = $categoriasModel->find($id);
		$this->assertIsArray($encontrada);
		$this->assertSame($nome, $encontrada['nome']);
	}
}

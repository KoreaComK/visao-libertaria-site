<?php

declare(strict_types=1);

use App\Models\PautasModel;
use CodeIgniter\Session\Handlers\ArrayHandler;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Services;
use Config\Session as SessionConfig;
use Tests\Support\SilentMockSession;

/**
 * Garante que a gravação não aplica htmlspecialchars (escape só na saída).
 *
 * @internal
 */
final class GravacaoSemHtmlspecialcharsTest extends CIUnitTestCase
{
	private const PAYLOAD = '<script>alert(1)</script>';

	/** @var list<string> */
	private array $pautasCriadas = [];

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
		$mockSession->set([
			'colaboradores' => [
				'id' => 1,
				'nome' => 'Tester',
				'permissoes' => ['1'],
			],
		]);
	}

	protected function tearDown(): void
	{
		if ($this->pautasCriadas !== []) {
			$db = \Config\Database::connect('default');
			foreach ($this->pautasCriadas as $id) {
				$db->table('pautas_curtidas')->where('pautas_id', $id)->delete();
				$db->table('pautas_comentarios')->where('pautas_id', $id)->delete();
				$db->table('pautas')->where('id', $id)->delete();
			}
			$this->pautasCriadas = [];
		}

		parent::tearDown();
	}

	/**
	 * @dataProvider provedorControllersSemHtmlspecialchars
	 */
	public function testControllersDeEscritaNaoChamamHtmlspecialchars(string $caminhoRelativo): void
	{
		$absoluto = ROOTPATH . $caminhoRelativo;
		$this->assertFileExists($absoluto);
		$fonte = (string) file_get_contents($absoluto);
		$this->assertStringNotContainsString(
			'htmlspecialchars(',
			$fonte,
			"{$caminhoRelativo} não deve escapar na gravação com htmlspecialchars()."
		);
	}

	public static function provedorControllersSemHtmlspecialchars(): array
	{
		return [
			'Pautas' => ['app/Controllers/Colaboradores/Pautas.php'],
			'Artigos' => ['app/Controllers/Colaboradores/Artigos.php'],
			'Admin' => ['app/Controllers/Colaboradores/Admin.php'],
			'Ancapsubot' => ['app/Controllers/Ancapsubot.php'],
			'Site' => ['app/Controllers/Site.php'],
		];
	}

	public function testPautaPersistidaMantemPayloadXssCruNoBanco(): void
	{
		if (ENVIRONMENT !== 'testing') {
			$this->markTestSkipped('Escrita isolada só em ENVIRONMENT=testing.');
		}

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

		Services::session()->set([
			'colaboradores' => [
				'id' => (int) $row['id'],
				'nome' => 'Tester',
				'permissoes' => ['1'],
			],
		]);

		$model = new PautasModel();
		$id = $model->getNovaUUID();
		$this->pautasCriadas[] = $id;

		$model->insert([
			'id' => $id,
			'colaboradores_id' => (int) $row['id'],
			'link' => 'https://teste-auto.invalid/xss-' . $id,
			'titulo' => '[TESTE_AUTO] ' . self::PAYLOAD,
			'texto' => 'Corpo ' . self::PAYLOAD,
			'imagem' => 'https://teste-auto.invalid/img.jpg',
			'criado' => $model->getNow(),
			'atualizado' => $model->getNow(),
		]);

		$salvo = $db->table('pautas')->where('id', $id)->get()->getRowArray();
		$this->assertIsArray($salvo);
		$this->assertSame('[TESTE_AUTO] ' . self::PAYLOAD, $salvo['titulo']);
		$this->assertSame('Corpo ' . self::PAYLOAD, $salvo['texto']);
		$this->assertStringNotContainsString('&lt;script&gt;', (string) $salvo['titulo']);
		$this->assertStringNotContainsString('&lt;script&gt;', (string) $salvo['texto']);
	}

	public function testArtigosCriaTextoDinamizadoEscapaCamposDoUsuario(): void
	{
		$fonte = (string) file_get_contents(ROOTPATH . 'app/Controllers/Colaboradores/Artigos.php');
		$this->assertStringContainsString("esc(\$artigo['gancho']", $fonte);
		$this->assertStringContainsString("esc(\$artigo['texto']", $fonte);
		$this->assertStringContainsString(
			"esc(\$artigo['colaboradores']['escrito']['apelido'])",
			$fonte
		);
	}
}

<?php

declare(strict_types=1);

use App\Models\ArtigosComentariosModel;
use App\Models\ArtigosModel;
use App\Models\ColaboradoresAtribuicoesModel;
use App\Models\ColaboradoresModel;
use App\Models\PautasModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Frente 3: Regressão de segurança (SQL Injection / bindings parametrizados) nos Models.
 *
 * @internal
 */
final class SegurancaModelsTest extends CIUnitTestCase
{
	protected function setUp(): void
	{
		parent::setUp();

		$dbConfig = config('Database');
		$dbConfig->defaultGroup = 'default';
		$dbConfig->tests = $dbConfig->default;
	}

	/**
	 * @dataProvider provedorPayloadsSqli
	 */
	public function testColaboradoresModelResisteASqli(string $payload): void
	{
		$model = new ColaboradoresModel();

		$porEmail = $model->getColaboradorPeloEmail($payload);
		$this->assertIsArray($porEmail);
		$this->assertCount(0, $porEmail);

		$porHash = $model->getColaboradorPeloHash($payload);
		$this->assertIsArray($porHash);
		$this->assertCount(0, $porHash);

		$busca = $model->getColaboradores($payload, $payload);
		$this->assertIsArray($busca);
		$this->assertCount(0, $busca);
	}

	/**
	 * @dataProvider provedorPayloadsSqli
	 */
	public function testPautasModelResisteASqliEEscapaCuringas(string $payload): void
	{
		$model = new PautasModel();

		$pesquisa = $model->getPautasPesquisa($payload)->get()->getResultArray();
		$this->assertIsArray($pesquisa);
		$this->assertCount(0, $pesquisa);

		$cadastrada = $model->isPautaCadastrada($payload);
		$this->assertSame(0, (int) $cadastrada);

		$porUsuario = $model->getPautasPorUsuario('2026-01-01 00:00:00', 999999999);
		$this->assertIsArray($porUsuario);
		$this->assertSame(0, (int) ($porUsuario[0]['qtd'] ?? 0));
	}

	public function testPautasPesquisaEscapaPorcentagemESublinhadoLiteral(): void
	{
		$model = new PautasModel();

		// Um termo composto apenas por curingas LIKE não deve casar toda a tabela
		$resultado = $model->getPautasPesquisa('%%%___%%%_inexistente_xyz')->get()->getResultArray();
		$this->assertIsArray($resultado);
		$this->assertCount(0, $resultado);
	}

	/**
	 * @dataProvider provedorPayloadsSqli
	 */
	public function testArtigosEComentariosModelsResistemASqli(string $payload): void
	{
		$artigosModel = new ArtigosModel();
		$comentariosModel = new ArtigosComentariosModel();

		$colabs = $artigosModel->getColaboradoresArtigo($payload);
		$this->assertIsArray($colabs);
		$this->assertCount(0, $colabs);

		$comentarios = $comentariosModel->getComentarios($payload);
		$this->assertIsArray($comentarios);
		$this->assertCount(0, $comentarios);

		$qtd = $artigosModel->getQuantidadeColaboracoesArtigosEscritos(999999999);
		$this->assertIsArray($qtd);
	}

	public function testColaboradoresAtribuicoesModelComIdInexistente(): void
	{
		$model = new ColaboradoresAtribuicoesModel();
		$atribuicoes = $model->getAtribuicoesColaborador(999999999);

		$this->assertIsArray($atribuicoes);
		$this->assertCount(0, $atribuicoes);
	}

	public static function provedorPayloadsSqli(): array
	{
		return [
			'or 1=1 simples' => ["' OR '1'='1"],
			'comentario sql' => ["admin' -- "],
			'union select' => ["' UNION SELECT 1,2,3 -- "],
			'stacked query' => ["1; DROP TABLE colaboradores; --"],
			'aspas duplas' => ['" OR "1"="1'],
		];
	}
}

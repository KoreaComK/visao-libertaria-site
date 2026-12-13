<?php

declare(strict_types=1);

use App\Libraries\SugestaoCategoriasPauta;
use CodeIgniter\Test\CIUnitTestCase;
use Config\InteligenciaArtificial;

/**
 * Testes unitários para SugestaoCategoriasPauta com cliente HTTP mockado.
 *
 * @internal
 */
final class LibrariesRestantesTest extends CIUnitTestCase
{
	public function testSugestaoCategoriasPautaSemConfiguracaoRetornaFalha(): void
	{
		$cfg = new InteligenciaArtificial();
		$cfg->chaveApi = '';
		$cfg->provedor = '';
		$cfg->modelo = '';

		$lib = new SugestaoCategoriasPauta($cfg);
		$res = $lib->sugerir('Título', 'Texto', 'https://exemplo.com', [['id' => 1, 'nome' => 'Economia']]);

		$this->assertFalse($res['ok']);
		$this->assertContains($res['erro'], ['sem_chave', 'sem_provedor', 'sem_modelo']);
		$this->assertSame([], $res['ids']);
	}

	public function testSugestaoCategoriasPautaComRespostaMockadaValida(): void
	{
		$cfg = new InteligenciaArtificial();
		$cfg->chaveApi = 'chave-teste';
		$cfg->provedor = 'openai';
		$cfg->modelo = 'gpt-4o-mini';

		$mockRequisitar = static fn (string $method, string $url, array $headers, array $payload): array => [
			'status' => 200,
			'body' => json_encode([
				'choices' => [
					[
						'message' => [
							'content' => '{"ids": [1, 3, 999]}',
						],
					],
				],
			], JSON_THROW_ON_ERROR),
		];

		$lib = new SugestaoCategoriasPauta($cfg, $mockRequisitar);
		$res = $lib->sugerirPauta(
			['titulo' => 'Bitcoin sobe', 'texto' => 'Mercado cripto em alta', 'link' => 'https://exemplo.com/btc'],
			[
				['id' => 1, 'nome' => 'Economia'],
				['id' => 2, 'nome' => 'Política'],
				['id' => 3, 'nome' => 'Bitcoin'],
			]
		);

		$this->assertTrue($res['ok']);
		// Apenas IDs presentes na lista ativa (999 deve ser filtrado)
		$this->assertSame([1, 3], $res['ids']);
	}

	public function testSugestaoCategoriasPautaComErroHttp(): void
	{
		$cfg = new InteligenciaArtificial();
		$cfg->chaveApi = 'chave-teste';
		$cfg->provedor = 'openai';
		$cfg->modelo = 'gpt-4o-mini';

		$mockRequisitar = static fn (): array => [
			'status' => 500,
			'body' => '{"error": "internal"}',
		];

		$lib = new SugestaoCategoriasPauta($cfg, $mockRequisitar);
		$res = $lib->sugerir('Título', 'Texto', 'https://exemplo.com', [['id' => 1, 'nome' => 'Economia']]);

		$this->assertFalse($res['ok']);
		$this->assertSame([], $res['ids']);
	}
}

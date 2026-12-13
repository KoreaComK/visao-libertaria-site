<?php

declare(strict_types=1);

use CodeIgniter\Session\Handlers\ArrayHandler;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Services;
use Config\Session as SessionConfig;
use Tests\Support\SilentMockSession;

/**
 * Regressão XSS: escape na saída (views/componentes críticos).
 *
 * @internal
 */
final class XssEscapeSaidaTest extends CIUnitTestCase
{
	private const PAYLOAD = '<script>alert("xss")</script>';

	protected function setUp(): void
	{
		parent::setUp();

		$sessionConfig = new SessionConfig();
		$mockSession = new SilentMockSession(new ArrayHandler($sessionConfig, '127.0.0.1'), $sessionConfig);
		$mockSession->setLogger(Services::logger());
		Services::injectMock('session', $mockSession);

		Services::session()->set([
			'colaboradores' => [
				'id' => 42,
				'nome' => 'Tester',
				'email' => 'teste@local.invalid',
				'avatar' => '',
				'permissoes' => ['1'],
			],
		]);

		helper(['pauta_imagem', 'time', 'avatar']); // avatar_helper.php
	}

	public function testCardPautaEscapaTituloTextoApelidoEDataAttributes(): void
	{
		$html = view('components/cards-verticais-simples-pautas', [
			'dados' => [
				'id' => '00000000-0000-4000-8000-000000000001',
				'titulo' => self::PAYLOAD,
				'texto' => 'Texto ' . self::PAYLOAD,
				'apelido' => 'user' . self::PAYLOAD,
				'link' => 'https://exemplo.invalid/"onclick="alert(1)',
				'pauta_antiga' => 'N',
				'criado' => '2026-01-15 12:00:00',
				'colaboradores_id' => 99,
				'qtde_curtidas' => 0,
				'qtde_comentarios' => 0,
				'curtido_por_mim' => false,
				'_list_index' => 99,
			],
		]);

		$this->assertStringNotContainsString('<script>alert("xss")</script>', $html);
		$this->assertStringContainsString('&lt;script&gt;', $html);
		$this->assertStringContainsString('data-bs-titulo="', $html);
		$this->assertDoesNotMatchRegularExpression('/data-bs-titulo="[^"]*<script/', $html);
		$this->assertStringContainsString(esc(self::PAYLOAD), $html);
		$this->assertStringContainsString(esc('Texto ' . self::PAYLOAD), $html);
	}

	public function testTemplateComentariosEscapaApelidoEComentario(): void
	{
		$html = view('template/templateComentarios', [
			'comentarios' => [
				[
					'id' => 'c1',
					'apelido' => self::PAYLOAD,
					'comentario' => 'Comentário ' . self::PAYLOAD,
					'avatar' => null,
					'criado' => '2026-01-15 12:00:00',
					'atualizado' => null,
					'colaboradores_id' => 1,
				],
			],
			'colaborador' => 2,
		]);

		$this->assertStringNotContainsString('<script>alert("xss")</script>', $html);
		$this->assertStringContainsString('&lt;script&gt;', $html);
		$this->assertStringContainsString(esc('Comentário ' . self::PAYLOAD), $html);
	}

	public function testEscHelperEscapaPayloadXssEmHtmlEAttr(): void
	{
		$this->assertSame(
			'&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;',
			esc(self::PAYLOAD)
		);
		$this->assertStringNotContainsString('<script>', esc(self::PAYLOAD, 'attr'));
		$this->assertStringContainsString('&lt;script&gt;', esc(self::PAYLOAD, 'attr'));
	}
}

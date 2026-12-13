<?php

declare(strict_types=1);

use App\Libraries\RetornoPadrao;
use CodeIgniter\Session\Handlers\ArrayHandler;
use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\SilentMockSession;
use Config\Services;
use Config\Session as SessionConfig;

/**
 * Frente 5: Helpers e Libraries puras (sem dependência de HTTP ou banco).
 *
 * @internal
 */
final class HelpersELibrariesPurasTest extends CIUnitTestCase
{
	protected function setUp(): void
	{
		parent::setUp();

		$sessionConfig = new SessionConfig();
		$mockSession = new SilentMockSession(new ArrayHandler($sessionConfig, '127.0.0.1'), $sessionConfig);
		$mockSession->setLogger(Services::logger());
		Services::injectMock('session', $mockSession);

		helper(['palavras', 'url_friendly', 'duracao', 'carteira', 'time', 'avatar', 'gera_hash_artigo', '_formata_video']);
	}

	public function testContarPalavrasTexto(): void
	{
		$this->assertSame(0, contar_palavras_texto(null));
		$this->assertSame(0, contar_palavras_texto(''));
		$this->assertSame(4, contar_palavras_texto('Visão Libertária em ação'));
		$this->assertSame(4, contar_palavras_texto('Ação, coração e razão'));
	}

	public function testNormalizarAcentosContagemPalavras(): void
	{
		$this->assertSame('acao coracao', normalizar_acentos_contagem_palavras('ação coração'));
		$this->assertSame('A E I O U N c', normalizar_acentos_contagem_palavras('Á É Í Ó Ú Ñ Ç'));
	}

	public function testUrlFriendly(): void
	{
		$this->assertSame('visao-libertaria', url_friendly('Visao Libertaria'));
		$this->assertSame('teste-de-url-', url_friendly('Teste.de!url?'));
		$this->assertSame('abc123', url_friendly('ABC#123$'));
	}

	public function testDuracaoHelpers(): void
	{
		$this->assertSame('2:00', duracao_hhmm_normalizar('2'));
		$this->assertSame('1:05', duracao_hhmm_normalizar('1:5'));
		$this->assertSame('1:30', duracao_hhmm_normalizar('1,30'));
		$this->assertSame('130:00', duracao_hhmm_normalizar('1h30'));

		$this->assertTrue(duracao_hhmm_valida('1:30'));
		$this->assertTrue(duracao_hhmm_valida('0:05'));
		$this->assertFalse(duracao_hhmm_valida('1:60'));
		$this->assertFalse(duracao_hhmm_valida('abc'));

		$this->assertSame('1.50', duracao_hhmm_para_decimal('1:30'));
		$this->assertSame('0.25', duracao_hhmm_para_decimal('0:15'));
		$this->assertNull(duracao_hhmm_para_decimal('0:00'));
		$this->assertNull(duracao_hhmm_para_decimal('invalido'));

		$this->assertSame('', decimal_para_duracao_hhmm(null));
		$this->assertSame('', decimal_para_duracao_hhmm(''));
		$this->assertSame('1:30', decimal_para_duracao_hhmm(1.5));
		$this->assertSame('0:00', decimal_para_duracao_hhmm(-2));
	}

	public function testCarteiraCadastrada(): void
	{
		$this->assertFalse(carteira_cadastrada(null));
		$this->assertFalse(carteira_cadastrada(''));
		$this->assertFalse(carteira_cadastrada('   '));
		$this->assertFalse(carteira_cadastrada('carteira-invalida-123'));
	}

	public function testRetornoPadrao(): void
	{
		$retorno = new RetornoPadrao();

		$array = $retorno->retorno(true, 'Sucesso', false, ['id' => 10]);
		$this->assertIsArray($array);
		$this->assertTrue($array['status']);
		$this->assertSame('Sucesso', $array['mensagem']);
		$this->assertSame(['id' => 10], $array['parametros']);

		$json = $retorno->retorno(false, 'Erro', true);
		$this->assertIsString($json);
		$decodificado = json_decode($json, true);
		$this->assertFalse($decodificado['status']);
		$this->assertSame('Erro', $decodificado['mensagem']);

		$htmlErros = $retorno->montaStringErro(['Erro 1', 'Erro 2']);
		$this->assertSame('Erro 1<br/>Erro 2<br/>', $htmlErros);
	}

	public function testTimeHelper(): void
	{
		$this->assertNull(app_time(null));
		$this->assertNull(app_time(''));

		$ref = \CodeIgniter\I18n\Time::parse('2026-12-11 12:00:00');
		$this->assertSame($ref, app_time($ref));
		$this->assertInstanceOf(\CodeIgniter\I18n\Time::class, app_time(new \DateTimeImmutable('2026-12-11 10:00:00')));

		$this->assertSame('', tempo_relativo(null, $ref));
		$this->assertSame('agora', tempo_relativo('2026-12-11 11:59:40', $ref));
		$this->assertSame('1 minuto atrás', tempo_relativo('2026-12-11 11:59:00', $ref));
		$this->assertSame('5 minutos atrás', tempo_relativo('2026-12-11 11:55:00', $ref));
		$this->assertSame('2 horas atrás', tempo_relativo('2026-12-11 10:00:00', $ref));
		$this->assertSame('3 dias atrás', tempo_relativo('2026-12-08 12:00:00', $ref));
		$this->assertSame('2 semanas atrás', tempo_relativo('2026-11-25 12:00:00', $ref));
		$this->assertSame('2 mêses atrás', tempo_relativo('2026-10-01 12:00:00', $ref));
		$this->assertSame('2 anos atrás', tempo_relativo('2024-01-01 12:00:00', $ref));
	}

	public function testAvatarHelper(): void
	{
		$this->assertStringContainsString('public/assets/avatar-default.png', avatar_padrao_url());
		$this->assertFalse(avatar_personalizado(null));
		$this->assertFalse(avatar_personalizado('   '));
		$this->assertTrue(avatar_personalizado('https://exemplo.com/foto.png'));

		$this->assertSame(avatar_padrao_url(), avatar_url(null));
		$this->assertSame('https://exemplo.com/foto.png', avatar_url('  https://exemplo.com/foto.png  '));
	}

	public function testGeraHashArtigoHelper(): void
	{
		$hashVazio = gera_hash_artigo(null);
		$this->assertSame(64, strlen($hashVazio));

		$artigo = [
			'titulo' => 'Título',
			'gancho' => 'Gancho',
			'texto' => 'Texto',
			'referencias' => 'Refs',
		];
		$this->assertSame(hash('sha256', 'TítuloGanchoTextoRefs'), gera_hash_artigo($artigo));
	}

	public function testFormataVideoHelper(): void
	{
		$this->assertNull(extrair_id_video_youtube(null));
		$this->assertNull(extrair_id_video_youtube(''));
		$this->assertSame('dQw4w9WgXcQ', extrair_id_video_youtube('dQw4w9WgXcQ'));
		$this->assertSame('dQw4w9WgXcQ', extrair_id_video_youtube('https://youtu.be/dQw4w9WgXcQ'));
		$this->assertSame('dQw4w9WgXcQ', extrair_id_video_youtube('https://youtube.com/embed/dQw4w9WgXcQ'));
		$this->assertSame('dQw4w9WgXcQ', extrair_id_video_youtube('https://youtube.com/shorts/dQw4w9WgXcQ'));
		$this->assertSame('dQw4w9WgXcQ', extrair_id_video_youtube('https://youtube.com/live/dQw4w9WgXcQ'));
		$this->assertNull(extrair_id_video_youtube('https://exemplo.com/video'));

		$this->assertSame('https://img.youtube.com/vi/dQw4w9WgXcQ/maxresdefault.jpg', cria_url_thumb('dQw4w9WgXcQ'));
		$this->assertSame('https://www.youtube.com/watch?v=dQw4w9WgXcQ', cria_link_watch('dQw4w9WgXcQ'));
		$this->assertSame('Visao-Libertaria', projeto_nome_para_url('Visao Libertaria'));
		$this->assertSame('Visao Libertaria', projeto_nome_da_url('Visao-Libertaria'));
	}
}

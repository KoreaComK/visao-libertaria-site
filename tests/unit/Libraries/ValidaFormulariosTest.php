<?php

declare(strict_types=1);

use App\Libraries\ValidaFormularios;
use CodeIgniter\Session\Handlers\ArrayHandler;
use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\SilentMockSession;
use CodeIgniter\Validation\Validation;
use Config\Services;
use Config\Session as SessionConfig;

/**
 * Testes unitários dos métodos de validação em App\Libraries\ValidaFormularios.
 *
 * @internal
 */
final class ValidaFormulariosTest extends CIUnitTestCase
{
	private ValidaFormularios $valida;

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

		$this->valida = new ValidaFormularios();
	}

	public function testValidaFormularioLoginColaborador(): void
	{
		$invalido = $this->valida->validaFormularioLoginColaborador([
			'email' => 'email-invalido',
			'senha' => '',
		]);
		$this->assertInstanceOf(Validation::class, $invalido);
		$this->assertNotEmpty($invalido->getErrors());

		Services::validation()->reset();
		$valido = $this->valida->validaFormularioLoginColaborador([
			'email' => 'usuario@exemplo.com',
			'senha' => 'senha123',
		]);
		$this->assertInstanceOf(Validation::class, $valido);
	}

	public function testValidaFormularioEsqueciSenhaEmailESenha(): void
	{
		$emailInvalido = $this->valida->validaFormularioEsqueciSenhaEmailColaborador(['email' => 'nao-e-email']);
		$this->assertNotEmpty($emailInvalido->getErrors());

		Services::validation()->reset();
		$emailValido = $this->valida->validaFormularioEsqueciSenhaEmailColaborador(['email' => 'teste@exemplo.com']);
		$this->assertInstanceOf(Validation::class, $emailValido);

		$senhaInvalida = $this->valida->validaFormularioEsqueciSenhaSenhaColaborador([
			'senha' => '123',
			'senhaconfirmacao' => '456',
		]);
		$this->assertNotEmpty($senhaInvalida->getErrors());
	}

	public function testValidaFormularioCadastroColaborador(): void
	{
		$invalido = $this->valida->validaFormularioCadastroColaborador([
			'apelido' => '',
			'email' => 'invalido',
			'senha' => '123',
			'senhaconfirmacao' => '456',
		]);
		$this->assertNotEmpty($invalido->getErrors());
	}

	public function testValidaFormularioContato(): void
	{
		$invalido = $this->valida->validaFormularioContato([
			'email' => 'invalido',
			'select-assunto' => '',
			'mensagem' => '',
		], false);
		$this->assertNotEmpty($invalido->getErrors());

		$bloqueado = $this->valida->validaFormularioContato([
			'email' => 'invalido',
			'select-assunto' => '',
			'mensagem' => '',
		], true);
		$this->assertNotEmpty($bloqueado->getErrors());
	}

	public function testValidaFormularioTrocarSenhaColaborador(): void
	{
		$invalido = $this->valida->validaFormularioTrocarSenhaColaborador([
			'senha_antiga' => '',
			'senha_nova' => '123',
			'senha_nova_confirmacao' => '456',
		]);
		$this->assertNotEmpty($invalido->getErrors());
	}

	public function testValidaFormularioPauta(): void
	{
		$invalido = $this->valida->validaFormularioPauta([
			'link' => 'nao-e-url',
			'titulo' => '',
			'texto' => '',
			'imagem' => '',
		]);
		$this->assertNotEmpty($invalido->getErrors());
	}

	public function testValidaFormularioArtigoSalvarECriadorECompleto(): void
	{
		$salvarInvalido = $this->valida->validaFormularioArtigoSalvar([
			'titulo' => '',
			'gancho' => '',
			'texto' => '',
			'referencias' => '',
		], false);
		$this->assertNotEmpty($salvarInvalido->getErrors());

		$criadorInvalido = $this->valida->validaFormularioArtigoCriador([
			'link' => 'invalido',
			'titulo' => '',
			'gancho' => '',
			'texto' => '',
			'referencias' => '',
		]);
		$this->assertNotEmpty($criadorInvalido->getErrors());

		$artigoInvalido = $this->valida->validaFormularioArtigo([
			'titulo' => '',
			'gancho' => '',
			'texto' => '',
			'referencias' => '',
		], false);
		$this->assertNotEmpty($artigoInvalido->getErrors());
	}

	public function testValidaFormularioArtigoNarracaoLinkEProducaoEPublicacao(): void
	{
		$narracaoInvalida = $this->valida->validaFormularioArtigoNarracaoLink(['audio' => '']);
		$this->assertNotEmpty($narracaoInvalida->getErrors());

		$producaoInvalida = $this->valida->validaFormularioProducao([
			'video_link' => 'invalido',
			'shorts_link' => '',
		]);
		$this->assertNotEmpty($producaoInvalida->getErrors());

		$publicacaoInvalida = $this->valida->validaFormularioPublicacao([
			'link_video_youtube' => 'invalido',
		]);
		$this->assertNotEmpty($publicacaoInvalida->getErrors());
	}

	public function testValidaFormularioCategoriasEPagamentoERemuneracaoEPaginasEstaticas(): void
	{
		$catInvalida = $this->valida->validaFormularioCategorias(['nome' => '']);
		$this->assertNotEmpty($catInvalida->getErrors());

		Services::validation()->reset();
		$catValida = $this->valida->validaFormularioCategorias(['nome' => 'Economia']);
		$this->assertInstanceOf(Validation::class, $catValida);

		$pagInvalido = $this->valida->validaFormularioCadastroPagamento([
			'titulo' => '',
			'quantidade_bitcoin' => '',
			'multiplicador_escrito' => '',
		]);
		$this->assertNotEmpty($pagInvalido->getErrors());

		$remInvalida = $this->valida->validaFormularioRemuneracao([
			'valor' => '',
			'descricao' => '',
		]);
		$this->assertNotEmpty($remInvalida->getErrors());

		$estaticaInvalida = $this->valida->validaFormularioPaginasEstaticas([
			'titulo' => '',
			'url_friendly' => '',
			'conteudo' => '',
		], null);
		$this->assertNotEmpty($estaticaInvalida->getErrors());
	}
}

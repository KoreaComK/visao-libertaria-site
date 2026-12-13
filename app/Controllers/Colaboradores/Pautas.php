<?php

namespace App\Controllers\Colaboradores;

use App\Controllers\BaseController;

use App\Libraries\VerificaPermissao;
use App\Libraries\ColaboradoresNotificacoes;
use CodeIgniter\I18n\Time;

class Pautas extends BaseController
{
	protected $colaboradoresNotificacoes;
	public $verificaPermissao;
	function __construct()
	{
		$this->colaboradoresNotificacoes = new ColaboradoresNotificacoes();
		$this->verificaPermissao = new verificaPermissao();
	}

	public function verificaPautaCadastrada()
	{
		$verifica = new verificaPermissao();
		$verifica->PermiteAcesso('1');

		$pautasModel = new \App\Models\PautasModel();

		$isAdmin = false;
		$permissoes = $this->session->get('colaboradores');
		$permissoes = $permissoes['permissoes'];
		if (in_array('7', $permissoes)) {
			$isAdmin = true;
		}

		$retorno = new \App\Libraries\RetornoPadrao();

		if ($this->request->isAJAX()) {
			$post = service('request')->getPost();

			if (isset($post['link_pauta'])) {
				$idIgnorar = isset($post['id_pauta']) && $post['id_pauta'] !== '' ? $post['id_pauta'] : null;
				$countPautas = $pautasModel->isPautaCadastrada($post['link_pauta'], $idIgnorar);

				if ($isAdmin || $countPautas == 0) {
					return $this->getInformacaoLink($post);
				} else {
					return $retorno->retorno(false, 'Pauta já cadastrada', true);
				}
			}
		}
		return $retorno->retorno(false, 'Não foi informado nenhum link', true);
	}

	public function cadastrar($idPautas = null)
	{
		$verifica = new verificaPermissao();
		$verifica->PermiteAcesso('1');

		$data = array();
		$configuracaoModel = new \App\Models\ConfiguracaoModel();
		$data['config'] = array();
		$data['config']['pauta_tamanho_maximo'] = $configuracaoModel->find('pauta_tamanho_maximo')['config_valor'];
		$data['config']['pauta_tamanho_minimo'] = $configuracaoModel->find('pauta_tamanho_minimo')['config_valor'];
		$data['config']['limite_pautas_diario'] = $configuracaoModel->find('limite_pautas_diario')['config_valor'];
		$data['config']['limite_pautas_semanal'] = $configuracaoModel->find('limite_pautas_semanal')['config_valor'];

		$retorno = new \App\Libraries\RetornoPadrao();
		$data['titulo'] = 'Sugira uma pauta';

		$pautasModel = new \App\Models\PautasModel();

		$isAdmin = false;
		$permissoes = $this->session->get('colaboradores');
		$permissoes = $permissoes['permissoes'];
		if (in_array('7', $permissoes)) {
			$isAdmin = true;
		}

		if ($this->request->isAJAX()) {

			$pautasModel = new \App\Models\PautasModel();

			$post = service('request')->getPost();
			if ($idPautas !== null) {
				$pautas = $pautasModel->find($idPautas);
				if ($pautas['colaboradores_id'] !== $this->session->get('colaboradores')['id']) {
					return $retorno->retorno(false, 'Você só pode alterar pautas que são suas e não de outros colaboradores.', true);
				}
				$post['link'] = $pautas['link'];
				$post['pauta_antiga'] = $pautas['pauta_antiga'];
			}

			$session = $this->session->get('colaboradores');

			$time = Time::today();
			$time = $time->toDateString();
			$quantidade_pautas = $pautasModel->getPautasPorUsuario($time, $session['id'])[0]['contador'];
			if (!$isAdmin && ($idPautas == null && $quantidade_pautas >= $data['config']['limite_pautas_diario'])) {
				return $retorno->retorno(false, 'O limite diário de pautas foi atingido. Tente novamente amanhã.', true);
			}

			$time = new Time('-7 days');
			$time = $time->toDateString();
			$quantidade_pautas = $pautasModel->getPautasPorUsuario($time, $session['id'])[0]['contador'];
			if (!$isAdmin && ($idPautas == null && $quantidade_pautas >= $data['config']['limite_pautas_semanal'])) {
				return $retorno->retorno(false, 'O limite semanal de pautas foi atingido. Tente novamente outro dia.', true);
			}

			$gerenciadorTextos = new \App\Libraries\GerenciadorTextos();
			$validaFormularios = new \App\Libraries\ValidaFormularios();
			$valida = $validaFormularios->validaFormularioPauta($post);
			if (empty($valida->getErrors())) {
				if (! $this->imagemUrlValida((string) ($post['imagem'] ?? ''))) {
					$post['imagem'] = base_url('public/assets/imagem-default.png');
				}
				if (!$isAdmin && ($gerenciadorTextos->contaPalavras($post['texto']) > $data['config']['pauta_tamanho_maximo'] || $gerenciadorTextos->contaPalavras($post['texto']) < $data['config']['pauta_tamanho_minimo'])) {
					return $retorno->retorno(false, 'O tamanho do texto está fora dos limites.', true);
				}

				// Impede URL duplicada (insert: qualquer existente; update: outro registo com o mesmo link)
				$countPautas = $pautasModel->isPautaCadastrada($post['link'], $idPautas);
				if ($countPautas != 0) {
					return $retorno->retorno(false, 'Pauta já cadastrada', true);
				}

				$dados = array();
				$dados['colaboradores_id'] = $session['id'];
				$dados['link'] = $post['link'];
				$dados['titulo'] = $post['titulo'];
				$dados['texto'] = $post['texto'];
				$dados['imagem'] = $post['imagem'];
				if ($isAdmin && isset($post['redatores']) && $post['redatores'] !== "") {
					$dados['redator_colaboradores_id'] = $post['redatores'];
				}
				if (isset($post['pauta_antiga']) && $post['pauta_antiga'] == 'S') {
					$dados['pauta_antiga'] = $post['pauta_antiga'];
				}
				if ($idPautas != null) {
					$pautas = $this->gravarPautas('update', $dados, $idPautas);
				} else {
					$dados['id'] = $pautasModel->getNovaUUID();
					$pautas = $this->gravarPautas('insert', $dados);
				}

				if ($pautas) {
					$msgOk = ($idPautas !== null && $idPautas !== '') ? 'Pauta alterada com sucesso.' : 'Pauta cadastrada com sucesso.';

					return $retorno->retorno(true, $msgOk, true);
				}

				$msgErro = ($idPautas !== null && $idPautas !== '') ? 'Ocorreu um erro ao alterar a pauta.' : 'Ocorreu um erro ao cadastrar a pauta.';

				return $retorno->retorno(false, $msgErro, true);
			} else {
				$erros = $valida->getErrors();
				$string_erros = '';
				foreach ($erros as $erro) {
					$string_erros .= $erro . "<br/>";
				}
				return $retorno->retorno(false, $string_erros, true);
			}
		}

		return redirect()->to(base_url() . 'site/noticias');
	}

	public function verificaImagem()
	{
		$verifica = new verificaPermissao();
		$verifica->PermiteAcesso('1');
		$retorno = new \App\Libraries\RetornoPadrao();
		$post = service('request')->getPost();
		if ($this->imagemUrlValida((string) ($post['imagem'] ?? ''))) {
			return $retorno->retorno(true, '', true);
		}

		return $retorno->retorno(false, 'A imagem não é válida.', true);
	}

	/**
	 * Aceita URL http/https pública (anti-SSRF) ou URL do próprio site.
	 * URLs file://, localhost, IPs privados/reservados e esquemas inválidos são rejeitadas.
	 */
	private function urlImagemPermitida(string $url): ?string
	{
		$url = trim($url);
		if ($url === '') {
			return null;
		}

		foreach ([base_url(), site_url()] as $base) {
			$base = rtrim((string) $base, '/');
			if ($base !== '' && (str_starts_with($url, $base . '/') || $url === $base)) {
				return $url;
			}
		}

		return (new \App\Libraries\ExtratorMetadadosLink())->validarUrl($url);
	}

	private function imagemUrlValida(string $url): bool
	{
		$urlPermitida = $this->urlImagemPermitida($url);
		if ($urlPermitida === null) {
			return false;
		}

		$caminhoLocal = $this->caminhoLocalDeUrlPublica($urlPermitida);
		if ($caminhoLocal !== null) {
			return is_array(@getimagesize($caminhoLocal));
		}

		return is_array(@getimagesize($urlPermitida));
	}

	/**
	 * Se a URL aponta para um arquivo sob public/ neste servidor, devolve o caminho local.
	 */
	private function caminhoLocalDeUrlPublica(string $url): ?string
	{
		foreach ([base_url(), site_url()] as $base) {
			$base = rtrim((string) $base, '/');
			if ($base === '' || ! str_starts_with($url, $base . '/')) {
				continue;
			}

			$relativo = substr($url, strlen($base) + 1);
			$relativo = explode('?', $relativo, 2)[0];
			$relativo = rawurldecode($relativo);
			$relativo = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativo);

			$candidato = rtrim(ROOTPATH, '/\\') . DIRECTORY_SEPARATOR . $relativo;
			$real = realpath($candidato);
			$publicRoot = realpath(ROOTPATH . 'public');
			if ($real === false || $publicRoot === false) {
				return null;
			}

			$prefixo = $publicRoot . DIRECTORY_SEPARATOR;
			if ($real === $publicRoot || str_starts_with($real, $prefixo)) {
				return $real;
			}
		}

		return null;
	}

	public function detalhe($idPautas = null)
	{
		$session = \Config\Services::session();
		$session->start();
		if (!$session->has('colaboradores') || $session->get('colaboradores')['id'] === NULL) {
			return redirect()->to(site_url('site/noticias'));
		}
		$verifica = new verificaPermissao();
		$verifica->PermiteAcesso('1');

		$retorno = new \App\Libraries\RetornoPadrao();
		$data = array();

		$configuracaoModel = new \App\Models\ConfiguracaoModel();
		$data['config'] = array();
		$data['config']['pauta_tamanho_maximo'] = $configuracaoModel->find('pauta_tamanho_maximo')['config_valor'];
		$data['config']['pauta_tamanho_minimo'] = $configuracaoModel->find('pauta_tamanho_minimo')['config_valor'];
		$data['config']['limite_pautas_diario'] = $configuracaoModel->find('limite_pautas_diario')['config_valor'];
		$data['config']['limite_pautas_semanal'] = $configuracaoModel->find('limite_pautas_semanal')['config_valor'];
		$retorno = new \App\Libraries\RetornoPadrao();
		$data['titulo'] = 'Leia a pauta';

		$pautasModel = new \App\Models\PautasModel();

		if ($idPautas != null) {
			$data['post'] = $pautasModel->withDeleted()->find($idPautas);
			$data['post']['status'] = true;
			if ($data['post'] == null || empty($data['post'])) {
				return $retorno->retorno(false, 'Não encontramos a pauta informada.', true);
			}
		} else {
			return $retorno->retorno(false, 'Não foi informado nenhuma pauta.', true);
		}
		return json_encode($data['post']);
	}

	public function detalhamento($idPautas = null)
	{
		$verifica = new verificaPermissao();
		$verifica->PermiteAcesso('1');

		$retorno = new \App\Libraries\RetornoPadrao();
		$data = array();
		$pautasModel = new \App\Models\PautasModel();

		if ($idPautas != null) {
			$data['pauta'] = $pautasModel->withDeleted()->find($idPautas);
			if ($data['pauta'] != null || !empty($data['pauta'])) {
				return view('colaboradores/colaborador_pautas_detalhes', $data);
			}
		}
		return redirect()->to(base_url() . 'site/noticias');
	}

	/**
	 * Resumo da pauta para expandir inline nos Recados do perfil.
	 */
	public function resumo($idPauta = null)
	{
		$verifica = new verificaPermissao();
		$verifica->PermiteAcesso('1');

		if ($idPauta === null || $idPauta === '') {
			return $this->response->setStatusCode(404)->setBody('Pauta não encontrada.');
		}

		$pautasModel = new \App\Models\PautasModel();
		$pauta = $pautasModel->withDeleted()->find($idPauta);
		if ($pauta === null || empty($pauta)) {
			return $this->response->setStatusCode(404)->setBody('Pauta não encontrada.');
		}

		$pautasComentariosModel = new \App\Models\PautasComentariosModel();
		$comentarios = array_reverse($pautasComentariosModel->getComentarios($idPauta) ?: []);
		$quemCurtiu = (new \App\Models\PautasCurtidasModel())->listarQuemCurtiu((string) $idPauta);

		$texto = (string) ($pauta['texto'] ?? '');
		$textoResumo = mb_strlen($texto) > 320
			? (rtrim(mb_substr($texto, 0, 320)) . '…')
			: $texto;

		return view('colaboradores/perfil_recado_pauta_resumo', [
			'pauta' => $pauta,
			'texto_resumo' => $textoResumo,
			'comentarios' => $comentarios,
			'quem_curtiu' => $quemCurtiu,
		]);
	}

	public function excluir($idPauta = null)
	{
		$verifica = new verificaPermissao();
		$verifica->PermiteAcesso('1');
		$data = array();

		$retorno = new \App\Libraries\RetornoPadrao();

		if ($idPauta != null) {
			$pautasModel = new \App\Models\PautasModel();
			$pauta = $pautasModel->find($idPauta);

			if ($pauta != null && !empty($pauta) && $pauta['colaboradores_id'] == $this->session->get('colaboradores')['id']) {
				$this->gravarPautas('delete', null, $pauta['id']);
				return $retorno->retorno(true, 'Pauta excluída com sucesso.', true);
			}
			return $retorno->retorno(false, 'Atenção! Pauta não encontrada para o seu usuário.', true);
		} else {
			return $retorno->retorno(false, 'Atenção! Pauta não encontrada.', true);
		}
	}

	public function fechar()
	{

		$verifica = new verificaPermissao();
		$verifica->PermiteAcesso('10');
		if ($this->request->getMethod() === 'POST') {
			$post = service('request')->getPost();
			$retorno = new \App\Libraries\RetornoPadrao();
			$pautasModel = new \App\Models\PautasModel();
			if (isset($post['metodo']) && $post['metodo'] == 'descartar') {
				$this->gravarPautas('delete', null, $post['id']);
				return $retorno->retorno(true, '', true);
			}
			if (isset($post['metodo']) && $post['metodo'] == 'reservar') {
				$gerenciadorTextos = new \App\Libraries\GerenciadorTextos();
				$gravar['id'] = $post['id'];
				$gravar['reservado'] = $pautasModel->getNow();
				$gravar['tag_fechamento'] = $gerenciadorTextos->simplificaString($post['tag']);
				$this->gravarPautas('save', $gravar);
				return $retorno->retorno(true, $gravar['tag_fechamento'], true);
			}
			if (isset($post['metodo']) && $post['metodo'] == 'cancelar') {
				$gravar['id'] = $post['id'];
				$gravar['reservado'] = NULL;
				$gravar['tag_fechamento'] = NULL;
				$this->gravarPautas('save', $gravar);
				return $retorno->retorno(true, '', true);
			}
			if (isset($post['metodo']) && $post['metodo'] == 'fechar') {
				helper('date');

				$pautasFechadasModel = new \App\Models\PautasFechadasModel();
				$pautasPautasFechadasModel = new \App\Models\PautasPautasFechadasModel();

				$tituloInformado = trim((string) ($post['titulo'] ?? ''));
				$gravar['titulo'] = $tituloInformado === ''
					? ('Pauta do dia ' . Time::now()->toLocalizedString('dd MMMM yyyy'))
					: $tituloInformado;
				$gravar['titulo'] = $pautasFechadasModel->tituloUnicoParaInsercao($gravar['titulo']);

				$pautas = $pautasModel->getPautasFechamento();
				if ($pautas == null || empty($pautas)) {
					return $retorno->retorno(false, 'Atenção! Não foi reservada nenhuma pauta.', true);
				}

				$idPautasFechadas = $pautasFechadasModel->insert($gravar);
				if ($idPautasFechadas === false) {
					return $retorno->retorno(false, 'Não foi possível gravar o fechamento. Tente novamente.', true);
				}
				$sujeitoFechamento = $this->session->get('colaboradores')['id'];
				foreach ($pautas as $pauta) {
					$pautasPautasFechadasModel->insert(array('pautas_fechadas_id' => $idPautasFechadas, 'pautas_id' => $pauta['id']));
					$this->gravarPautas('delete', null, $pauta['id']);
					$this->colaboradoresNotificacoes->cadastraNotificacao(
						$sujeitoFechamento,
						'escolheu',
						'pautas',
						'a pauta',
						$pauta['id']
					);
				}

				return $retorno->retorno(true, 'Fechamento da pauta feita com sucesso. Redirecionando para o fechamento...', true, [
					'id_pautas_fechadas' => (int) $idPautasFechadas,
				]);
			}
			return false;
		}


		$data = array();
		$data['titulo'] = 'Fechamento de Pautas';
		$pautasModel = new \App\Models\PautasModel();
		$data['pautasReservadas'] = $pautasModel->getReservadasParaPainelFechamento();
		$data['categoriasAtivas'] = (new \App\Models\CategoriasModel())->listarAtivasIdNome();
		return view('colaboradores/pautas_closing', $data);
	}

	public function pautasReservadasResumo()
	{
		$verifica = new verificaPermissao();
		$verifica->PermiteAcesso('10');
		$pautasModel = new \App\Models\PautasModel();
		$data['pautasReservadas'] = $pautasModel->getReservadasParaPainelFechamento();

		return view('template/pautas_reservadas_resumo', $data);
	}

	public function pautasList()
	{
		$verifica = new verificaPermissao();
		$verifica->PermiteAcesso('10');
		$data = [];
		if ($this->request->getMethod() === 'GET') {
			$get = service('request')->getGet();
			$pautasModel = new \App\Models\PautasModel();
			if (!isset($get['pesquisa']) || $get['pesquisa'] == '') {
				$get['pesquisa'] = NULL;
			}

			$modo = isset($get['categorias_modo']) ? (string) $get['categorias_modo'] : 'todas';
			$ids = [];
			if (isset($get['categorias']) && $get['categorias'] !== '') {
				foreach (explode(',', (string) $get['categorias']) as $id) {
					$n = (int) $id;
					if ($n > 0) {
						$ids[] = $n;
					}
				}
			}

			$filtroVazio = ($modo === 'nenhuma' || ($modo === 'ids' && $ids === []));
			$data['filtroCategoriasVazio'] = $filtroVazio;

			if ($filtroVazio) {
				$data['pautasList'] = [
					'pautas' => [],
					'pager' => null,
				];
			} else {
				$ordenacao = (isset($get['ordenacao']) && $get['ordenacao'] === 'recentes')
					? 'recentes'
					: 'curtidas';
				$pautas = $pautasModel->getPautasPesquisa($get['pesquisa'], $ordenacao);
				if ($modo === 'ids') {
					$pautas->aplicarFiltroPorCategorias($ids);
				}

				$porPagina = 36;
				$data['pautasList'] = [
					'pautas' => $pautas->paginate($porPagina, 'pautas'),
					'pager' => $pautas->pager
				];
			}
		}
		return view('template/templatePautasList', $data);
	}

	public function fechadas($idPautasFechadas = null)
	{
		$verifica = new verificaPermissao();
		$verifica->PermiteAcesso('10');
		if ($this->request->getMethod() === 'POST') {
			$post = service('request')->getPost();
			$retorno = new \App\Libraries\RetornoPadrao();
			$pautasModel = new \App\Models\PautasModel();
			if (isset($post['metodo']) && $post['metodo'] == 'cancelar') {
				$gravar['id'] = $post['id'];
				$gravar['reservado'] = NULL;
				$gravar['tag_fechamento'] = NULL;
				$this->gravarPautas('save', $gravar);
				return $retorno->retorno(true, '', true);
			}
			return false;
		}

		$data = array();

		if ($idPautasFechadas == null) {
			$data['titulo'] = 'Pautas Fechadas';
			return view('colaboradores/pautas_fechadas_list', $data);
		}

		$pautasFechadasModel = new \App\Models\PautasFechadasModel();
		$data['titulo'] = 'Informações da Pauta Fechada';
		$pautasPautasFechadasModel = new \App\Models\PautasPautasFechadasModel();
		$pautaDetail = $pautasFechadasModel->find($idPautasFechadas);
		$pautasPautaFechada = $pautasPautasFechadasModel->getPautasPorPautaFechada($idPautasFechadas);
		$data['pautaDetail'] = $pautaDetail;

		$idsPautasFechamento = array_column($pautasPautaFechada, 'id');
		$pautasComentariosModel = new \App\Models\PautasComentariosModel();
		$comentariosPorPauta = $pautasComentariosModel->contagensVisiveisPorPautasIds($idsPautasFechamento);
		foreach ($pautasPautaFechada as &$linhaPauta) {
			$pid = isset($linhaPauta['id']) ? trim((string) $linhaPauta['id']) : '';
			$linhaPauta['vl_qtde_comentarios'] = $pid === '' ? 0 : (int) ($comentariosPorPauta[$pid] ?? 0);
		}
		unset($linhaPauta);

		$pautasArray = [];
		$tag = NULL;
		foreach ($pautasPautaFechada as $ppf) {
			if ($tag != $ppf['tag_fechamento']) {
				$pautasArray[$ppf['tag_fechamento']] = array();
				$pautasArray[$ppf['tag_fechamento']]['pautas'] = array();
				$pautasArray[$ppf['tag_fechamento']]['colaboradores'] = array();
				$tag = $ppf['tag_fechamento'];
			}
			$pautasArray[$ppf['tag_fechamento']]['pautas'][] = $ppf;
			if (!in_array($ppf['apelido'], $pautasArray[$ppf['tag_fechamento']]['colaboradores'])) {
				$pautasArray[$ppf['tag_fechamento']]['colaboradores'][] = $ppf['apelido'];
			}
		}

		$data['pautasList'] = $pautasArray;
		return view('colaboradores/pautas_fechadas_detail', $data);
	}

	public function pautasFechadasList()
	{
		$verifica = new verificaPermissao();
		$verifica->PermiteAcesso('10');

		$pautasFechadasModel = new \App\Models\PautasFechadasModel();

		$porPagina = 24;
		if ($this->request->getMethod() === 'GET') {
			$get = $this->request->getGet();
			$fechamento = isset($get['fechamento']) ? trim((string) $get['fechamento']) : '';
			$tema = isset($get['tema']) ? trim((string) $get['tema']) : '';

			$pautasFechadasModel->aplicarSelectListagemComAgregados()
				->filtroTituloContem($fechamento !== '' ? $fechamento : null)
				->filtroTema($tema !== '' ? $tema : null)
				->orderBy('criado', 'DESC');

			$data['pautasList'] = [
				'pautas' => $pautasFechadasModel->paginate($porPagina, 'pautas'),
				'pager' => $pautasFechadasModel->pager,
				'total' => (int) $pautasFechadasModel->pager->getTotal('pautas'),
			];
		}
		return view('template/templatePautasFechadasList', $data);
	}

	public function curtir($idPauta = null)
	{
		$colaborador = $this->session->get('colaboradores');
		if (! is_array($colaborador) || ! isset($colaborador['id'])) {
			return $this->respostaCurtida(false, 'Faça login para curtir notícias.', 401);
		}
		if ($this->request->getMethod() !== 'POST') {
			return $this->respostaCurtida(false, 'Método não permitido.', 405);
		}

		$idPauta = trim((string) $idPauta);
		$pauta = $idPauta !== '' ? (new \App\Models\PautasModel())->find($idPauta) : null;
		if (! is_array($pauta)) {
			return $this->respostaCurtida(false, 'Notícia não encontrada.', 404);
		}

		$idColaborador = (int) $colaborador['id'];
		if ((int) $pauta['colaboradores_id'] === $idColaborador) {
			return $this->respostaCurtida(false, 'Você não pode curtir a sua própria notícia.', 403);
		}

		$acao = (string) $this->request->getPost('acao');
		if ($acao !== 'curtir' && $acao !== 'descurtir') {
			return $this->respostaCurtida(false, 'Ação inválida.', 400);
		}

		$pautasCurtidasModel = new \App\Models\PautasCurtidasModel();
		if ($acao === 'curtir') {
			$curtidaNova = $pautasCurtidasModel->curtir($idPauta, $idColaborador);
			if ($curtidaNova) {
				$this->colaboradoresNotificacoes->cadastraNotificacao($idColaborador, 'curtiu', 'pautas', 'a pauta', $idPauta);
			}
		} else {
			$pautasCurtidasModel->descurtir($idPauta, $idColaborador);
			$this->removerNotificacaoCurtida($idColaborador, $pauta);
		}

		return $this->respostaCurtida(true, $acao === 'curtir' ? 'Notícia curtida.' : 'Curtida removida.', 200, [
			'curtido' => $pautasCurtidasModel->isCurtida($idPauta, $idColaborador),
			'qtde_curtidas' => $pautasCurtidasModel->contagemPorPauta($idPauta),
		]);
	}

	private function removerNotificacaoCurtida(int $idColaborador, array $pauta): void
	{
		(new \App\Models\ColaboradoresNotificacoesModel())
			->where('sujeito_colaboradores_id', $idColaborador)
			->where('colaboradores_id', $pauta['colaboradores_id'])
			->where('acao', 'curtiu')
			->where('objeto', 'pautas')
			->where('id_objeto', $pauta['id'])
			->delete();
	}

	private function respostaCurtida(bool $status, string $mensagem, int $codigo, array $extras = [])
	{
		return $this->response
			->setStatusCode($codigo)
			->setJSON(array_merge([
				'status' => $status,
				'mensagem' => $mensagem,
				'parametros' => false,
			], $extras));
	}

	public function comentarios($idPauta)
	{
		// Mesmo perfil que fecha/consulta pautas (10) e colaboradores com permissão de pauta (1).
		$this->verificaPermissao->PermiteAcesso(array('1', '10'));
		$pautasComentariosModel = new \App\Models\PautasComentariosModel();
		if ($this->request->getMethod() === 'POST') {
			$post = $this->request->getPost();
			if (isset($post['metodo']) && $post['metodo'] == 'excluir') {
				$comentario = $pautasComentariosModel->find($post['id_comentario']);
				if ($comentario !== null && $comentario['colaboradores_id'] == $this->session->get('colaboradores')['id']) {
					$comentario['atualizado'] = $pautasComentariosModel->getNow();
					$pautasComentariosModel->save($comentario);
					$pautasComentariosModel->db->transStart();
					$pautasComentariosModel->delete($comentario['id']);
					$pautasComentariosModel->db->transComplete();
					$this->colaboradoresNotificacoes->cadastraNotificacao($this->session->get('colaboradores')['id'], 'excluiu', 'pautas', 'o comentário na pauta', $idPauta, true);
					return $this->response->setJSON([
						'status' => true,
						'mensagem' => 'Comentário excluído com sucesso',
						'parametros' => false,
					]);
				}
				return $this->response->setJSON([
					'status' => false,
					'mensagem' => 'Erro ao excluir o comentário.',
					'parametros' => false,
				]);
			}
			if (isset($post['metodo']) && $post['metodo'] == 'inserir' && trim($post['comentario']) !== '') {
				$comentario = [
					'id' => $pautasComentariosModel->getNovaUUID(),
					'colaboradores_id' => $this->session->get('colaboradores')['id'],
					'pautas_id' => $idPauta,
					'comentario' => $post['comentario'],
				];
				$pautasComentariosModel->db->transStart();
				$save = $pautasComentariosModel->insert($comentario);
				$pautasComentariosModel->db->transComplete();
				if ($save === false) {
					return $this->response->setJSON([
						'status' => false,
						'mensagem' => implode(' ', $pautasComentariosModel->errors()),
						'parametros' => false,
					]);
				}
				$this->colaboradoresNotificacoes->cadastraNotificacao($this->session->get('colaboradores')['id'], 'comentou', 'pautas', 'na pauta', $idPauta, true);
				return $this->response->setJSON([
					'status' => true,
					'mensagem' => 'Comentário feito com sucesso.',
					'parametros' => false,
				]);
			}
			if (isset($post['metodo']) && $post['metodo'] == 'alterar' && trim($post['id_comentario']) !== '') {
				$comentario = $pautasComentariosModel->find($post['id_comentario']);
				if ($comentario !== null && $comentario['colaboradores_id'] == $this->session->get('colaboradores')['id']) {
					$comentario['atualizado'] = $pautasComentariosModel->getNow();
					$comentario['comentario'] = $post['comentario'];
					$pautasComentariosModel->db->transStart();
					$ok = $pautasComentariosModel->save($comentario);
					$pautasComentariosModel->db->transComplete();
					if ($ok === false) {
						return $this->response->setJSON([
							'status' => false,
							'mensagem' => implode(' ', $pautasComentariosModel->errors()),
							'parametros' => false,
						]);
					}
					$this->colaboradoresNotificacoes->cadastraNotificacao($this->session->get('colaboradores')['id'], 'alterou', 'pautas', 'o comentário na pauta', $idPauta, true);
					return $this->response->setJSON([
						'status' => true,
						'mensagem' => 'Comentário alterado com sucesso.',
						'parametros' => false,
					]);
				}
				return $this->response->setJSON([
					'status' => false,
					'mensagem' => 'Erro ao alterar o comentário.',
					'parametros' => false,
				]);
			}
			return $this->response->setJSON([
				'status' => false,
				'mensagem' => 'Erro ao salvar comentário',
				'parametros' => false,
			]);
		} else {
			$comentarios = $pautasComentariosModel->getComentarios($idPauta);
			return view('template/templateComentarios', array('comentarios' => $comentarios, 'colaborador' => $this->session->get('colaboradores')['id']));
		}
	}

	private function getInformacaoLink($post)
	{
		$configuracaoModel = new \App\Models\ConfiguracaoModel();
		$dataMaximaPauta = (int) $configuracaoModel->find('pauta_dias_antigo')['config_valor'];
		$extrator = new \App\Libraries\ExtratorMetadadosLink();

		return json_encode($extrator->montarRespostaApi($post['link_pauta'] ?? '', $dataMaximaPauta));
	}

	private function gravarPautas($tipo, $dados, $id = null)
	{
		$pautasModel = new \App\Models\PautasModel();
		$retorno = null;
		$acao = false;
		$pautasModel->db->transStart();
		switch ($tipo) {
			case 'update':
				$retorno = $pautasModel->update($id, $dados);
				$acao = 'alterou';
				break;
			case 'insert':
				$retorno = $pautasModel->insert($dados);
				$acao = 'cadastrou';
				break;
			case 'save':
				$retorno = $pautasModel->save($dados);
				$acao = 'alterou';
				break;
			case 'delete':
				$retorno = $pautasModel->delete($id);
				break;
			default:
				$retorno = false;
				break;
		}
		$pautasModel->db->transComplete();

		if ($tipo === 'delete' && $retorno && $id !== null && $id !== '') {
			(new \App\Libraries\CacheImagemPauta())->removerArquivo((string) $id);
		}

		if ($acao !== false && ($id != null || !is_bool($retorno) || (is_array($dados) && !empty($dados['id'])))) {
			$sujeito = $this->session->get('colaboradores')['id'];
			if ($id != null && $id !== '') {
				$idObjeto = $id;
			} elseif (is_array($dados) && !empty($dados['id'])) {
				$idObjeto = $dados['id'];
			} else {
				$idObjeto = $retorno;
			}

			if ($acao === 'cadastrou') {
				// Recado para o próprio autor: "Você postou a pauta X"
				$this->colaboradoresNotificacoes->cadastraNotificacao(
					$sujeito,
					'postou',
					'pautas',
					'a pauta',
					$idObjeto,
					false,
					true
				);
			} else {
				$this->colaboradoresNotificacoes->cadastraNotificacao($sujeito, $acao, 'pautas', 'a pauta', $idObjeto, true);
			}
		}

		return $retorno;
	}

}

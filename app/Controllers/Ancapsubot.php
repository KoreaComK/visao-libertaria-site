<?php

namespace App\Controllers;
use CodeIgniter\I18n\Time;

use CodeIgniter\API\ResponseTrait;
use CodeIgniter\Controller;

class Ancapsubot extends BaseController
{
	use ResponseTrait;
	/*HOME PAGE*/
	public function pauta()
	{
		$method = $this->request->getMethod();
		if ($method === 'POST') {
			$post = $this->request->getpost();
			if ($post === false || !empty($post)) {
				$configuracaoModel = new \App\Models\ConfiguracaoModel();
				$data['config'] = array();
				$data['config']['pauta_bot_hash'] = $configuracaoModel->find('pauta_bot_hash')['config_valor'];
				$hashInformado = $post['hash'] ?? null;
				$hashEsperado = (string) ($data['config']['pauta_bot_hash'] ?? '');
				if (! is_string($hashInformado) || $hashEsperado === '' || ! hash_equals($hashEsperado, $hashInformado)) {
					return $this->fail('Erro. Hash de acesso não informada ou inválida.');
				}
				$validaFormularios = new \App\Libraries\ValidaFormularios();
				$valida = $validaFormularios->validaFormularioPauta($post);
				if (empty($valida->getErrors())) {
					$gerenciadorTextos = new \App\Libraries\GerenciadorTextos();
					$data = array();
					$data['config']['pauta_tamanho_maximo'] = $configuracaoModel->find('pauta_tamanho_maximo')['config_valor'];
					$data['config']['pauta_tamanho_minimo'] = $configuracaoModel->find('pauta_tamanho_minimo')['config_valor'];
					$data['config']['limite_pautas_diario'] = $configuracaoModel->find('limite_pautas_diario')['config_valor'];
					$data['config']['limite_pautas_semanal'] = $configuracaoModel->find('limite_pautas_semanal')['config_valor'];
					if ($gerenciadorTextos->contaPalavras($post['texto']) > $data['config']['pauta_tamanho_maximo'] || $gerenciadorTextos->contaPalavras($post['texto']) < $data['config']['pauta_tamanho_minimo']) {
						return $this->fail('O tamanho do texto está fora dos limites.');
					}

					if(!isset($post['twitterHandle']) || $post['twitterHandle'] == '' || $post['twitterHandle'] == NULL) {
						return $this->fail('Erro. O usuário não foi informado.');
					}

					$colaboradoresModel = new \App\Models\ColaboradoresModel();
					$pautasModel = new \App\Models\PautasModel();
					$colaborador = $colaboradoresModel->where('twitter',$gerenciadorTextos->simplificaString($post['twitterHandle']))->get()->getResultArray();
					if(empty($colaborador)) {
						return $this->fail('Erro. Usuário não encontrado no site.');
					}
					$colaborador = $colaborador[0]['id'];
					
					$time = new Time('-1 days');
					$time = $time->toDateTimeString();
					$quantidade_pautas = $pautasModel->getPautasPorUsuario($time,$colaborador)[0]['contador'];
					if($quantidade_pautas >= $data['config']['limite_pautas_diario']) {
						return $this->fail('Erro. O limite diário de pautas foi atingido. Tente novamente amanhã.');
					}

					$time = new Time('-7 days');
					$time = $time->toDateTimeString();
					$quantidade_pautas = $pautasModel->getPautasPorUsuario($time,$colaborador)[0]['contador'];
					if($quantidade_pautas >= $data['config']['limite_pautas_semanal']) {
						return $this->fail('Erro. O limite semanal de pautas foi atingido. Tente novamente outro dia.');
					}

					if ($pautasModel->isPautaCadastrada($post['link']) != 0) {
						return $this->fail('Pauta já cadastrada.');
					}

					$imagem = (string) ($post['imagem'] ?? '');
					if (! $this->imagemUrlValida($imagem)) {
						$imagem = base_url('public/assets/imagem-default.png');
					}

					$dados = array();
					$dados['colaboradores_id'] = $colaborador;
					$dados['id'] = $pautasModel->getNovaUUID();
					$dados['link'] = (string) $post['link'];
					$dados['titulo'] = (string) $post['titulo'];
					$dados['texto'] = (string) $post['texto'];
					$dados['imagem'] = $imagem;
					$dados['pauta_antiga'] = 'N';
					$retorno = $pautasModel->insert($dados);
					if ($retorno !== false) {
						return $this->respondCreated('Pauta cadastrada com sucesso.');
					} else {
						return $this->fail('Erro na gravação das informações.');
					}
				} else {
					$erros = $valida->getErrors();
					$string_erros = '';
					foreach ($erros as $erro) {
						$string_erros .= $erro . "<br/>";
					}
					return $this->fail($string_erros);
				}
			} else {
				return $this->fail('Erro. Os dados não foram informados.');
			}
		}
		return $this->fail('Acesso proibido. Utilize apenas o método POST.');
	}

	/**
	 * Aceita URL http/https pública (anti-SSRF) ou URL do próprio site.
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

}

<?php

namespace App\Libraries;

use App\Controllers\BaseController;

class ValidaFormularios extends BaseController
{

	public function validaFormularioCadastroColaborador($post)
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'apelido' => [
				'label' => 'Apelido',
				'rules' => 'required|max_length[40]|is_unique[colaboradores.apelido]|string_com_acentos|min_length[6]'
			],
			'email' => [
				'label' => 'E-mail',
				'rules' => 'required|max_length[255]|valid_email|is_unique[colaboradores.email]',
			],
			'senha' => [
				'label' => 'Senha',
				'rules' => 'required|max_length[5000]|min_length[10]|matches[senhaconfirmacao]'
			],
		]);
		$validation->run($post);
		return $validation;
	}

	public function validaFormularioEsqueciSenhaEmailColaborador($post)
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'email' => [
				'label' => 'E-mail',
				'rules' => 'required|max_length[255]|valid_email|is_not_unique[colaboradores.email]'
			],
		]);
		$validation->run($post);
		return $validation;
	}

	public function validaFormularioContato($post, $bloqueio = false)
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'email' => [
				'label' => 'E-mail',
				'rules' => 'required|valid_email'
			],
			'select-assunto' => [
				'label' => 'Assunto',
				'rules' => 'required'
			],
			'mensagem' => [
				'label' => 'Mensagem',
				'rules' => 'required|max_length[1000]'
			],
		]);
		if($bloqueio !== false) {
			$validation->setRules([
				'email' => [
					'label' => 'E-mail',
					'rules' => 'required|valid_email'
				],
				'select-assunto' => [
					'label' => 'Assunto',
					'rules' => 'required'
				],
				'mensagem' => [
					'label' => 'Mensagem',
					'rules' => 'required|max_length[1000]'
				],
				'redesocial' => [
					'label' => 'Rede social',
					'rules' => 'required'
				],
				'perfil' => [
					'label' => 'Perfil',
					'rules' => 'required'
				],
			]);
		}
		$validation->run($post);
		return $validation;
	}

	public function validaFormularioEsqueciSenhaSenhaColaborador($post)
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'senha' => [
				'label' => 'Senha',
				'rules' => 'required|max_length[5000]|min_length[10]|matches[senhaconfirmacao]'
			],
		]);
		$validation->run($post);
		return $validation;
	}

	public function validaFormularioLoginColaborador($post)
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'email' => [
				'label' => 'E-mail',
				'rules' => 'required|valid_email|is_not_unique[colaboradores.email]'
			],
			'senha' => [
				'label' => 'Senha',
				'rules' => 'required'
			],
		]);
		$validation->run($post);
		return $validation;
	}

	public function validaFormularioPerfilColaborador($post, $id)
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'apelido' => [
				'label' => 'Nome Público (Apelido)',
				'rules' => 'required|max_length[40]|min_length[6]|string_com_acentos|is_unique[colaboradores.apelido,id,' . $id . ']'
			],
			'twitter' => [
				'label' => 'Twitter',
				'rules' => 'permit_empty|max_length[255]|is_unique[colaboradores.twitter,id,' . $id . ']'
			],
			'carteira' => [
				'label' => 'Carteira Bitcoin',
				'rules' => 'permit_empty|max_length[255]|carteira_bitcoin|is_unique[colaboradores.carteira,id,' . $id . ']'
			]
		]);
		$validation->run($post);
		return $validation;
	}

	public function validaFormularioPerfilColaboradorFile()
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'avatar' => [
				'label' => 'Avatar',
				'rules' => 'is_image[avatar]|ext_in[avatar,png]|mime_in[avatar,image/png]|max_size[avatar,1024]|max_dims[avatar,2048,2048]'
			],
		]);
		$validation->run();
		return $validation;
	}

	public function validaFormularioTrocarSenhaColaborador($post)
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'senha_antiga' => [
				'label' => 'Senha Antiga',
				'rules' => 'required'
			],
			'senha_nova' => [
				'label' => 'Nova Senha',
				'rules' => 'required|max_length[5000]|min_length[10]|matches[senha_nova_confirmacao]'
			]
		]);
		$validation->run($post);
		return $validation;
	}

	public function validaFormularioPauta($post)
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'link' => [
				'label' => 'Link da Notícia',
				'rules' => 'required|max_length[255]|valid_url_strict'
			],
			'titulo' => [
				'label' => 'Título',
				'rules' => 'required|max_length[255]|min_length[10]'
			],
			'texto' => [
				'label' => 'Texto da pauta',
				'rules' => 'required|min_length[10]|max_length[600]'
			],
			'imagem' => [
				'label' => 'Link da Imagem',
				'rules' => 'required|max_length[255]|valid_url_strict'
			]
		]);
		$validation->run($post);
		return $validation;
	}

	public function validaFormularioArtigoSalvar($post, $pauta = false)
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'tipo_artigo' => [
				'label' => 'Tipo do Artigo',
				'rules' => 'required'
			],
			'titulo' => [
				'label' => 'Título do Artigo',
				'rules' => 'required|max_length[255]|min_length[10]'
			],
			'texto' => [
				'label' => 'Texto do Artigo',
				'rules' => 'required'
			],
			// 'categorias' => [
			// 	'label' => 'Categorias',
			// 	'rules' => 'required',
			// 	'errors' => [
			// 		'required' => 'O campo {field} é obrigatório.',
			// 	],
			// ]
		]);
		if ($pauta === false) {
			$validation->setRule(
				'link',
				'Link da Notícia',
				'required|max_length[255]|valid_url_strict',
				[
					'required' => 'O campo {field} é obrigatório.',
					'max_length' => 'O campo {field} é muito grande. O máximo é {param} caracteres',
					'valid_url_strict' => 'O campo {field} precisa ser uma URL válida.',
				]
			);
		}
		$validation->run($post);
		return $validation;
	}

	public function validaFormularioArtigoCriador($post)
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'video_link' => [
				'label' => 'Link do Vídeo no YouTube',
				'rules' => 'permit_empty|max_length[255]|valid_url_strict'
			],
			'shorts_link' => [
				'label' => 'Link do Shorts no YouTube',
				'rules' => 'permit_empty|max_length[255]|valid_url_strict'
			]
		]);
		$validation->run($post);
		return $validation;
	}

	public function validaFormularioArtigo($post, $pauta = false)
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'tipo_artigo' => [
				'label' => 'Tipo do Artigo',
				'rules' => 'required'
			],
			'titulo' => [
				'label' => 'Título do Artigo',
				'rules' => 'required|max_length[100]|min_length[10]'
			],
			'gancho' => [
				'label' => 'Gancho',
				'rules' => 'required|max_length[600]|min_length[25]'
			],
			'texto' => [
				'label' => 'Texto do Artigo',
				'rules' => 'required'
			],
			'referencias' => [
				'label' => 'Referências',
				'rules' => 'required'
			],
			// 'imagem' => [
			// 	'label' => 'Imagem',
			// 	'rules' => 'required'
			// ]
			// 'categorias' => [
			// 	'label' => 'Categorias',
			// 	'rules' => 'required',
			// 	'errors' => [
			// 		'required' => 'O campo {field} é obrigatório.',
			// 	],
			// ]
		]);
		if ($pauta === false) {
			$validation->setRule(
				'link',
				'Link da Notícia',
				'required|max_length[255]|valid_url_strict',
				[
					'required' => 'O campo {field} é obrigatório.',
					'max_length' => 'O campo {field} é muito grande. O máximo é {param} caracteres',
					'valid_url_strict' => 'O campo {field} precisa ser uma URL válida.',
				]
			);
		}
		$validation->run($post);
		return $validation;
	}

	public function validaFormularioArtigoImagem()
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'imagem' => [
				'label' => 'Imagem',
				'rules' => 'uploaded[imagem]|is_image[imagem]|ext_in[imagem,jpg,png,jpeg,avif]|max_size[imagem,5120]'
			],
		]);
		$validation->run();
		return $validation;
	}

	public function validaFormularioArtigoNarracaoFile()
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'audio' => [
				'label' => 'Arquivo de Áudio',
				'rules' => 'uploaded[audio]|ext_in[audio,mp3]|mime_in[audio,audio/mpeg,audio/mp3]|max_size[audio,40960]'
			],
		]);
		$validation->run();
		return $validation;
	}

	public function validaFormularioArtigoNarracaoLink($post)
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'link_mp4' => [
				'label' => 'Link do MP4',
				'rules' => 'required|max_length[255]|valid_url_strict'
			],
		]);
		$validation->run($post);
		return $validation;
	}

	public function validaFormularioAdministracaoGerais()
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			// 'banner' => [
			// 	'label' => 'Arquivo do Banner',
			// 	'rules' => 'ext_in[banner,png]|max_size[banner,3072]'
			// ],
			'rodape' => [
				'label' => 'Imagem Rodapé',
				'rules' => 'ext_in[rodape,png]|mime_in[rodape,image/png]|max_size[rodape,1024]'
			],
			'favicon' => [
				'label' => 'Imagem Favicon',
				'rules' => 'ext_in[favicon,ico]|mime_in[favicon,image/x-icon,image/vnd.microsoft.icon,image/ico,image/icon]|max_size[favicon,100]'
			],
			'estilos' => [
				'label' => 'Arquivo de Estilos',
				'rules' => 'ext_in[estilos,css]|mime_in[estilos,text/css,text/plain]|max_size[estilos,3072]'
			],
		]);
		$validation->run();
		return $validation;
	}
	
	public function validaFormularioProducao($post, $pauta = false)
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'video_link' => [
				'label' => 'Link do Vídeo',
				'rules' => 'required|max_length[255]|valid_url_strict'
			],
			'shorts_link' => [
				'label' => 'Link do Shorts',
				'rules' => 'required|permit_empty|max_length[255]|valid_url_strict'
			]
		]);
		$validation->run($post);
		return $validation;
	}

	public function validaFormularioPublicacao($post, $pauta = false)
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'link_video_youtube' => [
				'label' => 'Link do Vídeo',
				'rules' => 'required|max_length[255]|valid_url_strict'
			]
		]);
		$validation->run($post);
		return $validation;
	}

	public function validaFormularioCadastroPagamento($post)
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'quantidade_bitcoin' => [
				'label' => 'Quantidade de Bitcoin',
				'rules' => 'required|decimal'
			],
			'multiplicador_escrito' => [
				'label' => 'Multiplicador Escrito',
				'rules' => 'required|integer'
			],
			'multiplicador_revisado' => [
				'label' => 'Multiplicador Revisado',
				'rules' => 'required|integer'
			],'multiplicador_narrado' => [
				'label' => 'Multiplicador Narrado',
				'rules' => 'required|integer'
			],'multiplicador_produzido' => [
				'label' => 'Multiplicador Produzido',
				'rules' => 'required|integer'
			],
			'hash_transacao' => [
				'label' => 'Hash da Transação de Pagamento',
				'rules' => 'required'
			]
		]);
		$validation->run($post);
		return $validation;
	}

	public function validaFormularioCategorias($post)
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'nome' => [
				'label' => 'Nome',
				'rules' => 'required|max_length[255]'
			]
		]);
		$validation->run($post);
		return $validation;
	}

	public function validaFormularioRemuneracao($post)
	{
		$validation = \Config\Services::validation();
		$tipo = $post['tipo'] ?? '';
		$rules = [
			'tipo' => [
				'label' => 'Tipo de remuneração',
				'rules' => 'required|in_list[F,H,A]'
			],
		];
		if ($tipo === 'A') {
			$rules['valor_fixo_reais'] = [
				'label' => 'Valor fixo',
				'rules' => 'required|decimal|greater_than[0]'
			];
			$rules['valor_horas_reais'] = [
				'label' => 'Valor por horas',
				'rules' => 'required|decimal|greater_than[0]'
			];
		} else {
			$rules['valor_reais'] = [
				'label' => 'Valor a receber',
				'rules' => 'required|decimal|greater_than[0]'
			];
		}
		if ($tipo === 'H' || $tipo === 'A') {
			$rules['horas_trabalhadas'] = [
				'label' => 'Horas trabalhadas',
				'rules' => 'required|regex_match[/^\d{1,4}:[0-5]\d$/]',
				'errors' => [
					'regex_match' => 'Informe as horas no formato horas:minutos, por exemplo 160:30.',
				],
			];
		}
		$validation->setRules($rules);
		$validation->run($post);
		return $validation;
	}

	public function validaFormularioRemuneracaoArquivo()
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'arquivo' => [
				'label' => 'Arquivo de detalhamento',
				'rules' => 'uploaded[arquivo]|ext_in[arquivo,pdf,jpg,jpeg,png]|mime_in[arquivo,application/pdf,image/jpeg,image/png]|max_size[arquivo,5120]'
			],
		]);
		$validation->run();
		return $validation;
	}

	public function validaFormularioPaginasEstaticas($post,$id)
	{
		$validation = \Config\Services::validation();
		$validation->setRules([
			'titulo' => [
				'label' => 'Título',
				'rules' => 'required'
			],
			'conteudo' => [
				'label' => 'Conteúdo',
				'rules' => 'required|min_length[25]'
			],
			'ativo' => [
				'label' => 'Ativo',
				'rules' => 'required'
			],
			'localizacao' => [
				'label' => 'Localização',
				'rules' => 'required'
			],
			'url_friendly' => [
				'label' => 'URL Amigável',
				'rules' => 'required|is_unique[paginas_estaticas.url_friendly,id,' . $id . ']'
			]
		]);
		$validation->run($post);
		return $validation;
	}
}
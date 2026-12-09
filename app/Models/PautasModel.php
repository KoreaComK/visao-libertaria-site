<?php

namespace App\Models;

use CodeIgniter\Model;

class PautasModel extends Model
{
	protected $DBGroup = 'default';
	protected $table = 'pautas';
	protected $primaryKey = 'id';
	protected $useAutoIncrement = false;
	protected $returnType = 'array';
	protected $useSoftDeletes = true;
	protected $protectFields = false;
	protected $allowedFields = [];

	// // Dates
	// protected $useTimestamps = false;
	protected $dateFormat = 'datetime';
	protected $createdField = 'criado';
	protected $updatedField = 'atualizado';
	protected $deletedField = 'excluido';

	// // Validation
	// protected $validationRules      = [];
	// protected $validationMessages   = [];
	// protected $skipValidation       = false;
	// protected $cleanValidationRules = true;

	// Callbacks
	protected $allowCallbacks = true;
	protected $afterInsert = ['cadastraHistoricoUsuarioInserir'];
	protected $afterUpdate = ['cadastraHistoricoUsuarioAlterar'];
	protected $beforeDelete = ['desvincularCategoriasSeExclusaoPermanente'];

	public function isPautaCadastrada($link, $id = null)
	{
		$sql = 'SELECT count(1) as contador FROM pautas WHERE link = ?';
		$params = [$link];
		if ($id !== null && $id !== '') {
			$sql .= ' AND id <> ?';
			$params[] = (string) $id;
		}
		$query = $this->db->query($sql, $params);
		return $query->getResultArray()[0]['contador'];
	}

	public function getNovaUUID()
	{
		$query = $this->db->query("SELECT uuid() AS id");
		return $query->getResult('array')[0]['id'];
	}

	public function getNow()
	{
		$query = $this->db->query("SELECT now() AS now");
		return $query->getResult('array')[0]['now'];
	}

	public function getPautasFechamento()
	{
		$query = $this->db->query("SELECT * FROM pautas WHERE reservado IS NOT NULL AND excluido IS NULL ORDER BY tag_fechamento ASC");
		return $query->getResult('array');
	}

	/**
	 * Pautas com reservado preenchido (mesmo critério de getPautasFechamento), com apelido do colaborador.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function getReservadasParaPainelFechamento(): array
	{
		$query = $this->db->query(
			'SELECT pautas.*, colaboradores.apelido AS apelido, '
			. 'COALESCE(curtidas_agg.qtde_curtidas, 0) AS qtde_curtidas '
			. 'FROM pautas '
			. 'INNER JOIN colaboradores ON pautas.colaboradores_id = colaboradores.id '
			. 'LEFT JOIN ('
			. 'SELECT pcu.pautas_id, COUNT(1) AS qtde_curtidas '
			. 'FROM pautas_curtidas pcu '
			. 'GROUP BY pcu.pautas_id'
			. ') curtidas_agg ON curtidas_agg.pautas_id = pautas.id '
			. 'WHERE pautas.reservado IS NOT NULL AND pautas.excluido IS NULL '
			. 'ORDER BY pautas.tag_fechamento ASC, '
			. 'COALESCE(curtidas_agg.qtde_curtidas, 0) DESC, pautas.criado DESC'
		);

		return $query->getResultArray();
	}

	public function getPautas($reservado = false, $excluido = false, $redatores = false, $pesquisa = NULL, string $ordenacao = 'curtidas')
	{
		$this->builder()
			->select(
				'pautas.*, colaboradores.apelido AS apelido, '
				. 'COALESCE(comentarios_agg.qtde_comentarios, 0) AS qtde_comentarios, '
				. 'COALESCE(curtidas_agg.qtde_curtidas, 0) AS qtde_curtidas',
				false
			)
			->join('colaboradores', 'pautas.colaboradores_id = colaboradores.id');
		$this->aplicarJoinContagemComentarios();
		$this->aplicarJoinContagemCurtidas();
		$this->builder()->where('colaboradores.shadowban', 'N');
		if ($redatores === true) {
			$this->builder()->where('pautas.redator_colaboradores_id IS NOT NULL');
		}
		if ($redatores !== false && $redatores !== true) {
			$this->builder()->where('pautas.redator_colaboradores_id',$redatores);
		}
		if ($redatores === false) {
			$this->builder()->where('pautas.redator_colaboradores_id IS NULL');
		}
		if ($reservado === false) {
			$this->builder()->where('pautas.reservado IS NULL');
		}
		if ($excluido === true) {
			$this->withDeleted();
		}
		if ($pesquisa !== NULL && $pesquisa !== '') {
			$pesquisaEscapada = $this->db->escapeLikeString($pesquisa);
			$this->builder()->groupStart()
				->like('pautas.link', $pesquisaEscapada)
				->orLike('pautas.titulo', $pesquisaEscapada)
				->orLike('pautas.texto', $pesquisaEscapada)
				->groupEnd();
		}
		if ($ordenacao === 'recentes') {
			$this->builder()->orderBy('pautas.criado', 'DESC');
		} else {
			$this->builder()
				->orderBy('COALESCE(curtidas_agg.qtde_curtidas, 0)', 'DESC', false)
				->orderBy('pautas.criado', 'DESC');
		}
		return $this;
	}

	public function getPautasPesquisa($pesquisa = NULL, string $ordenacao = 'curtidas')
	{
		$this->builder()
			->select(
				'pautas.*, colaboradores.apelido AS apelido, pautas_fechadas.titulo AS nome_pauta_fechada, '
				. 'COALESCE(comentarios_agg.qtde_comentarios, 0) AS qtde_comentarios, '
				. 'COALESCE(curtidas_agg.qtde_curtidas, 0) AS qtde_curtidas',
				false
			)
			->join('colaboradores', 'pautas.colaboradores_id = colaboradores.id')
			->join('pautas_pautas_fechadas','pautas.id = pautas_pautas_fechadas.pautas_id','LEFT')
			->join('pautas_fechadas','pautas_fechadas.id = pautas_pautas_fechadas.pautas_fechadas_id','LEFT');
		$this->aplicarJoinContagemComentarios();
		$this->aplicarJoinContagemCurtidas();
		$this->builder()->where('pautas.redator_colaboradores_id IS NULL')
			->where('colaboradores.shadowban', 'N');
		if ($ordenacao === 'recentes') {
			$this->builder()->orderBy('pautas.criado', 'DESC');
		} else {
			$this->builder()
				->orderBy('COALESCE(curtidas_agg.qtde_curtidas, 0)', 'DESC', false)
				->orderBy('pautas.criado', 'DESC');
		}
		if ($pesquisa !== NULL && $pesquisa !== '') {
			$pesquisaEscapada = $this->db->escapeLikeString($pesquisa);
			$this->builder()->groupStart()
				->like('pautas.link', $pesquisaEscapada)
				->orLike('pautas.titulo', $pesquisaEscapada)
				->orLike('pautas.texto', $pesquisaEscapada)
				->groupEnd();
			return $this->withDeleted();
		}
		return $this;
		
	}

	/**
	 * Restringe às pautas que tenham ao menos uma das categorias (OR).
	 *
	 * @param list<int> $categoriaIds
	 * @return $this
	 */
	public function aplicarFiltroPorCategorias(array $categoriaIds)
	{
		$ids = [];
		foreach ($categoriaIds as $id) {
			$n = (int) $id;
			if ($n > 0) {
				$ids[$n] = $n;
			}
		}
		if ($ids === []) {
			return $this;
		}

		$lista = implode(',', $ids);
		$this->builder()->where(
			"EXISTS (SELECT 1 FROM pautas_categorias pc WHERE pc.pautas_id = pautas.id AND pc.categorias_id IN ({$lista}))",
			null,
			false
		);

		return $this;
	}

	public function getPautasPorUsuario($data, $usuario)
	{
		$query = $this->db->query(
			'SELECT count(1) as contador FROM pautas WHERE colaboradores_id = ? AND criado >= ?',
			[(int) $usuario, $data]
		);
		return $query->getResult('array');
	}

	/**
	 * Pautas ativas sem nenhuma linha em pautas_categorias, mais novas primeiro.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function getPautasSemCategoria(int $limite): array
	{
		if ($limite < 1) {
			return [];
		}

		return $this->db->table($this->table)
			->select('pautas.id, pautas.titulo, pautas.texto, pautas.link')
			->join('pautas_categorias', 'pautas_categorias.pautas_id = pautas.id', 'left')
			->where('pautas.excluido', null)
			->where('pautas_categorias.pautas_id', null)
			->orderBy('pautas.criado', 'DESC')
			->limit($limite)
			->get()
			->getResultArray();
	}

	private function subqueryContagemComentarios(): string
	{
		return $this->db->table('pautas_comentarios pc')
			->select('pc.pautas_id, COUNT(1) AS qtde_comentarios', false)
			->join('colaboradores co', 'co.id = pc.colaboradores_id')
			->where('pc.excluido', null)
			->groupBy('pc.pautas_id')
			->getCompiledSelect();
	}

	private function aplicarJoinContagemComentarios(): void
	{
		$subquery = $this->subqueryContagemComentarios();
		$this->builder()->join("({$subquery}) comentarios_agg", 'comentarios_agg.pautas_id = pautas.id', 'left', false);
	}

	private function aplicarJoinContagemCurtidas(): void
	{
		$subquery = $this->db->table('pautas_curtidas pcu')
			->select('pcu.pautas_id, COUNT(1) AS qtde_curtidas', false)
			->groupBy('pcu.pautas_id')
			->getCompiledSelect();
		$this->builder()->join("({$subquery}) curtidas_agg", 'curtidas_agg.pautas_id = pautas.id', 'left', false);
	}

	protected function cadastraHistoricoUsuarioInserir(array $dados)
	{
		return $this->cadastraHistoricoUsuario($dados, 'inserir');
	}

	/**
	 * FK NO ACTION: na exclusão permanente, apaga pautas_categorias e pautas_curtidas antes da pauta.
	 */
	protected function desvincularCategoriasSeExclusaoPermanente(array $dados)
	{
		if (empty($dados['purge'])) {
			return $dados;
		}

		$ids = $dados['id'] ?? [];
		if (! is_array($ids)) {
			$ids = [$ids];
		}

		(new PautasCategoriasModel())->deletePorPautas($ids);
		(new PautasCurtidasModel())->deletePorPautas($ids);

		return $dados;
	}

	protected function cadastraHistoricoUsuarioAlterar(array $dados)
	{
		return $this->cadastraHistoricoUsuario($dados, 'alterar');
	}

	protected function cadastraHistoricoUsuarioExcluir(array $dados)
	{
		return $this->cadastraHistoricoUsuario($dados, 'excluir');
	}


	private function cadastraHistoricoUsuario(array $dados, $acao)
	{	
		$colaboradoresHistoricosModel = new \App\Models\ColaboradoresHistoricosModel();
		$this->session = \Config\Services::session();
		$this->session->start();

		$dados_inseridos = $dados['data'];
		if(!isset($dados_inseridos['id']) && isset($dados['id'])) {
			$dados_inseridos['id'] = $dados['id'][0];
		}

		$dados_inseridos['colaboradores_id'] = $this->session->get('colaboradores')['id'];

		if (!isset($dados_inseridos['colaboradores_id'])) {
			return $dados;
		}

		$inserirArray = [
			'id' => $colaboradoresHistoricosModel->getNovaUUID(),
			'colaboradores_id' => $dados_inseridos['colaboradores_id'],
			'acao' => $acao,
			'objeto' => 'pautas',
			'objeto_id' => $dados_inseridos['id'],
			'criado' => $colaboradoresHistoricosModel->getNow()
		];
		$colaboradoresHistoricosModel->insert($inserirArray);
		return $dados_inseridos;
	}
}
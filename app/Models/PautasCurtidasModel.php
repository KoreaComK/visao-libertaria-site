<?php

namespace App\Models;

use CodeIgniter\Model;

class PautasCurtidasModel extends Model
{
	protected $DBGroup = 'default';
	protected $table = 'pautas_curtidas';
	protected $primaryKey = 'pautas_id';
	protected $useAutoIncrement = false;
	protected $returnType = 'array';
	protected $useSoftDeletes = false;
	protected $protectFields = false;
	protected $allowedFields = ['pautas_id', 'colaboradores_id', 'criado'];

	/**
	 * @return bool true quando a curtida foi gravada agora; false se já existia.
	 */
	public function curtir(string $pautaId, int $colaboradorId): bool
	{
		$this->db->table($this->table)
			->ignore(true)
			->insert([
				'pautas_id' => $pautaId,
				'colaboradores_id' => $colaboradorId,
			]);

		return $this->db->affectedRows() > 0;
	}

	public function descurtir(string $pautaId, int $colaboradorId): bool
	{
		return $this->db->table($this->table)
			->where('pautas_id', $pautaId)
			->where('colaboradores_id', $colaboradorId)
			->delete() !== false;
	}

	public function isCurtida(string $pautaId, int $colaboradorId): bool
	{
		return $this->db->table($this->table)
			->where('pautas_id', $pautaId)
			->where('colaboradores_id', $colaboradorId)
			->countAllResults() > 0;
	}

	public function contagemPorPauta(string $pautaId): int
	{
		return $this->db->table($this->table)
			->where('pautas_id', $pautaId)
			->countAllResults();
	}

	/**
	 * Apelidos de quem curtiu a pauta, do mais recente ao mais antigo.
	 *
	 * @return list<array{apelido: string, colaboradores_id: int|string, criado?: string}>
	 */
	public function listarQuemCurtiu(string $pautaId): array
	{
		$rows = $this->db->table($this->table . ' pc')
			->select('c.apelido AS apelido, pc.colaboradores_id, pc.criado')
			->join('colaboradores c', 'c.id = pc.colaboradores_id')
			->where('pc.pautas_id', $pautaId)
			->orderBy('pc.criado', 'DESC')
			->get()
			->getResultArray();

		return is_array($rows) ? $rows : [];
	}

	/**
	 * @param list<mixed> $pautaIds
	 * @return array<string, true> pautas_id => true
	 */
	public function idsCurtidosPorColaborador(int $colaboradorId, array $pautaIds): array
	{
		$ids = $this->normalizarIds($pautaIds);
		if ($ids === []) {
			return [];
		}

		$rows = $this->db->table($this->table)
			->select('pautas_id')
			->where('colaboradores_id', $colaboradorId)
			->whereIn('pautas_id', $ids)
			->get()
			->getResultArray();

		$map = [];
		foreach ($rows as $r) {
			$map[(string) $r['pautas_id']] = true;
		}

		return $map;
	}

	/**
	 * Remove curtidas de uma ou mais pautas (necessário antes de apagar a pauta de vez).
	 *
	 * @param list<mixed> $pautaIds
	 */
	public function deletePorPautas(array $pautaIds): bool
	{
		$ids = $this->normalizarIds($pautaIds);
		if ($ids === []) {
			return true;
		}

		return $this->db->table($this->table)
			->whereIn('pautas_id', $ids)
			->delete() !== false;
	}

	/**
	 * @param list<mixed> $pautaIds
	 * @return list<string>
	 */
	private function normalizarIds(array $pautaIds): array
	{
		$ids = [];
		foreach ($pautaIds as $id) {
			$id = trim((string) $id);
			if ($id !== '') {
				$ids[$id] = $id;
			}
		}

		return array_values($ids);
	}
}

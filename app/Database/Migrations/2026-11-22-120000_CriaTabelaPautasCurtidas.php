<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

final class CriaTabelaPautasCurtidas extends Migration
{
	private string $tabela = 'pautas_curtidas';

	public function up(): void
	{
		$this->forge->addField([
			'pautas_id' => [
				'type' => 'VARCHAR',
				'constraint' => 36,
			],
			'colaboradores_id' => [
				'type' => 'INT',
			],
			'criado' => [
				'type' => 'DATETIME',
				'default' => new RawSql('CURRENT_TIMESTAMP'),
			],
		]);

		// A PK composta garante uma única curtida por colaborador em cada pauta.
		$this->forge->addPrimaryKey(['pautas_id', 'colaboradores_id']);
		$this->forge->addKey('colaboradores_id');

		// Sem FK: colaboradores é MyISAM e o InnoDB não aceita FK para ela.
		// Charset/collation iguais a pautas.id para o JOIN usar o índice.
		$this->forge->createTable($this->tabela, true, [
			'ENGINE' => 'InnoDB',
			'CHARSET' => 'latin1',
			'COLLATE' => 'latin1_general_ci',
		]);
	}

	public function down(): void
	{
		$this->forge->dropTable($this->tabela, true);
	}
}

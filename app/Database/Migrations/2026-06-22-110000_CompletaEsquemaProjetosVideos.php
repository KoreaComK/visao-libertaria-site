<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CompletaEsquemaProjetosVideos extends Migration
{
	public function up(): void
	{
		if (! $this->db->fieldExists('listar', 'projetos')) {
			$this->forge->addColumn('projetos', [
				'listar' => ['type' => 'CHAR', 'constraint' => 1, 'default' => 'N'],
			]);
		}

		if (! $this->db->fieldExists('canal_youtube_id', 'projetos')) {
			$this->forge->addColumn('projetos', [
				'canal_youtube_id' => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => ''],
			]);
		}

		$this->forge->addField([
			'video_id' => ['type' => 'VARCHAR', 'constraint' => 11],
			'projetos_id' => ['type' => 'INT', 'unsigned' => true],
			'titulo' => ['type' => 'VARCHAR', 'constraint' => 255],
			'publicado' => ['type' => 'DATETIME'],
			'thumbnail' => ['type' => 'VARCHAR', 'constraint' => 255],
		]);
		$this->forge->addPrimaryKey('video_id');
		$this->forge->createTable('projetos_videos', true);
	}

	public function down(): void
	{
		// O esquema pode anteceder esta migration e conter projetos e vídeos em uso.
	}
}

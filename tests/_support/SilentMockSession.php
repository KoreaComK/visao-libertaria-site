<?php

declare(strict_types=1);

namespace Tests\Support;

use CodeIgniter\Test\Mock\MockSession;

/**
 * MockSession que não chama ini_set/session_start (evita falha no PHPUnit
 * quando headers já foram enviados).
 */
final class SilentMockSession extends MockSession
{
	public function start()
	{
		return $this;
	}
}

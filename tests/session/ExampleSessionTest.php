<?php

declare(strict_types=1);

use CodeIgniter\Session\Handlers\ArrayHandler;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Services;
use Config\Session as SessionConfig;
use Tests\Support\SilentMockSession;

/**
 * @internal
 */
final class ExampleSessionTest extends CIUnitTestCase
{
	public function testSessionSimple(): void
	{
		$sessionConfig = new SessionConfig();
		$mockSession = new SilentMockSession(new ArrayHandler($sessionConfig, '127.0.0.1'), $sessionConfig);
		$mockSession->setLogger(Services::logger());
		Services::injectMock('session', $mockSession);

		$session = Services::session();
		$session->set('logged_in', 123);
		$this->assertSame(123, $session->get('logged_in'));
	}
}

<?php

declare(strict_types=1);

/**
 * Entrada para tarefa agendada do Plesk (tipo "Executar um script PHP").
 * O "Executar um comando" no domínio cai no chroot e não acha o PHP do /opt/plesk.
 */

use CodeIgniter\Boot;
use Config\Paths;

// Bloqueia execução via HTTP (browser). Mantém CLI e o runner do Plesk
// ("Executar um script PHP"), que pode aparecer como cgi/cgi-fcgi sem contexto web.
$ehHttp = isset($_SERVER['REQUEST_METHOD'])
	|| (isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] !== '');
if ($ehHttp) {
	http_response_code(403);
	exit('Somente tarefa agendada / CLI.');
}

$sapi = PHP_SAPI;
$permitido = in_array($sapi, ['cli', 'phpdbg', 'cgi', 'cgi-fcgi'], true);
if (! $permitido) {
	http_response_code(403);
	exit('Somente tarefa agendada / CLI.');
}

$_SERVER['argv'] = [__FILE__, 'cron:cachear-imagens-pautas'];
$_SERVER['argc'] = 2;

$minPhpVersion = '8.2';
if (version_compare(PHP_VERSION, $minPhpVersion, '<')) {
	exit(sprintf(
		'Your PHP version must be %s or higher to run CodeIgniter. Current version: %s%s',
		$minPhpVersion,
		PHP_VERSION,
		PHP_EOL
	));
}

error_reporting(E_ALL);
ini_set('display_errors', '1');
// Processamento GD de thumbs: Plesk costuma vir com 128M.
ini_set('memory_limit', '256M');

define('FCPATH', __DIR__ . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR);
chdir(FCPATH);

require FCPATH . '../app/Config/Paths.php';

$paths = new Paths();

require $paths->systemDirectory . '/Boot.php';

exit(Boot::bootSpark($paths));

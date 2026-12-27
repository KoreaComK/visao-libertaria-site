<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;

/** @backupGlobals enabled */
final class PaginacaoVideosTest extends CIUnitTestCase
{
	/** @dataProvider paginas */
	public function testRolagemUsaOLinkDaProximaPagina(int $pagina, int $total, ?int $proxima): void
	{
		$_SESSION['colaboradores'] = ['id' => null, 'permissoes' => []];
		$pager = service('pager')->store('default', $pagina, 10, $total);
		$pager->setPath('site/videos/Projeto-Exemplo');
		$html = view('_videos', ['videosList' => ['videos' => [], 'pager' => $pager]]);

		$documento = new DOMDocument();
		$documento->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
		$links = (new DOMXPath($documento))->query('//a[contains(concat(" ", normalize-space(@class), " "), " next_page ")]');

		if ($proxima === null) {
			$this->assertCount(0, $links);
			$this->assertStringContainsString("path: '.vl-site-videos .next_page'", $html);
			return;
		}

		$this->assertCount(1, $links);
		$href = $links->item(0)->getAttribute('href');
		$this->assertStringContainsString('/site/videos/Projeto-Exemplo', $href);
		$this->assertSame('page=' . $proxima, parse_url($href, PHP_URL_QUERY));
		$this->assertStringContainsString("path: '.vl-site-videos .next_page'", $html);
	}

	public static function paginas(): array
	{
		return [
			'primeira página' => [1, 21, 2],
			'página intermediária' => [2, 21, 3],
			'última página' => [3, 21, null],
			'página única' => [1, 10, null],
			'sem vídeos' => [1, 0, null],
		];
	}
}

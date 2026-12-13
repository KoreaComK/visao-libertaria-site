<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Garante que uploads sensíveis exigem mime_in (além de extensão).
 * Assertivas na fonte para não depender de ValidaFormularios (extends BaseController/session).
 *
 * @internal
 */
final class UploadMimeRegrasTest extends CIUnitTestCase
{
	private string $fonteValida;

	private string $fontePerfil;

	protected function setUp(): void
	{
		parent::setUp();
		$this->fonteValida = (string) file_get_contents(ROOTPATH . 'app/Libraries/ValidaFormularios.php');
		$this->fontePerfil = (string) file_get_contents(ROOTPATH . 'app/Controllers/Colaboradores/Perfil.php');
	}

	public function testAvatarExigeMimePng(): void
	{
		$this->assertStringContainsString('mime_in[avatar,image/png]', $this->fonteValida);
		$this->assertStringContainsString('is_image[avatar]', $this->fonteValida);
	}

	public function testAudioNarracaoExigeMimeMp3(): void
	{
		$this->assertStringContainsString('mime_in[audio,audio/mpeg,audio/mp3]', $this->fonteValida);
	}

	public function testRemuneracaoArquivoExigeMimePdfJpegPng(): void
	{
		$this->assertStringContainsString(
			'mime_in[arquivo,application/pdf,image/jpeg,image/png]',
			$this->fonteValida
		);
	}

	public function testLayoutAdminExigeMimeEmRodapeFaviconEEstilos(): void
	{
		$this->assertStringContainsString('mime_in[rodape,image/png]', $this->fonteValida);
		$this->assertStringContainsString('mime_in[favicon,', $this->fonteValida);
		$this->assertStringContainsString('mime_in[estilos,text/css,text/plain]', $this->fonteValida);
	}

	public function testPerfilSalvarRemuneracaoRejeitaMimeForaDaLista(): void
	{
		$this->assertStringContainsString("'application/pdf' => 'pdf'", $this->fontePerfil);
		$this->assertStringContainsString("'image/jpeg' => 'jpg'", $this->fontePerfil);
		$this->assertStringContainsString("'image/png' => 'png'", $this->fontePerfil);
		$this->assertStringContainsString('getMimeType()', $this->fontePerfil);
		$this->assertMatchesRegularExpression(
			'/if\s*\(\s*!\s*isset\(\s*\$extPorMime\[\$mime\]\s*\)\s*\)\s*\{\s*return\s+null;/s',
			$this->fontePerfil
		);
	}
}

<?php

declare(strict_types=1);

use App\Libraries\GerenciadorTextos;
use App\Libraries\ValidaRegras;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Testes unitários completos para ValidaRegras e GerenciadorTextos.
 *
 * @internal
 */
final class ValidaRegrasEGerenciadorTextosTest extends CIUnitTestCase
{
	public function testStringComAcentos(): void
	{
		$valida = new ValidaRegras();

		$this->assertTrue($valida->string_com_acentos('Visão Libertária 2026 - Teste_OK: 100%'));
		$this->assertFalse($valida->string_com_acentos('<script>alert(1)</script>'));
		$this->assertFalse($valida->string_com_acentos(''));
	}

	public function testCarteiraBitcoinVaziaEAceita(): void
	{
		$valida = new ValidaRegras();
		$error = null;

		$this->assertTrue($valida->carteira_bitcoin(null, $error));
		$this->assertTrue($valida->carteira_bitcoin('', $error));
		$this->assertTrue($valida->carteira_bitcoin('   ', $error));
	}

	public function testCarteiraBitcoinP2PKHEnderecoValidoEInvalido(): void
	{
		$valida = new ValidaRegras();
		$error = null;

		// Endereço P2PKH clássico válido (genesis block)
		$this->assertTrue($valida->carteira_bitcoin('1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa', $error));

		// Checksum adulterado
		$this->assertFalse($valida->carteira_bitcoin('1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNb', $error));
		$this->assertNotNull($error);

		// Caractere fora do alfabeto Base58 (0, O, I, l)
		$error = null;
		$this->assertFalse($valida->carteira_bitcoin('1OIl000000000000000000000000000000', $error));
		$this->assertNotNull($error);
	}

	public function testCarteiraBitcoinP2SHEnderecoValidoEInvalido(): void
	{
		$valida = new ValidaRegras();
		$error = null;

		// Endereço P2SH válido
		$this->assertTrue($valida->carteira_bitcoin('3J98t1WpEZ73CNmQviecrnyiWrnqRhWNLy', $error));

		// Checksum adulterado
		$this->assertFalse($valida->carteira_bitcoin('3J98t1WpEZ73CNmQviecrnyiWrnqRhWNLz', $error));
		$this->assertNotNull($error);
	}

	public function testCarteiraBitcoinBech32EBech32m(): void
	{
		$valida = new ValidaRegras();
		$error = null;

		// SegWit v0 (Bech32) válido (BIP-173)
		$this->assertTrue($valida->carteira_bitcoin('bc1qw508d6qejxtdg4y5r3zarvary0c5xw7kv8f3t4', $error));

		// SegWit v1 Taproot (Bech32m) válido (BIP-350)
		$this->assertTrue($valida->carteira_bitcoin('bc1p0xlxvlhemja6c4dqv22uapctqupfhlxm9h8z3k2e72q4k9hcz7vqzk5jj0', $error));

		// Bech32 maiúsculo válido
		$this->assertTrue($valida->carteira_bitcoin('BC1QW508D6QEJXTDG4Y5R3ZARVARY0C5XW7KV8F3T4', $error));

		// Mixed case deve falhar
		$error = null;
		$this->assertFalse($valida->carteira_bitcoin('bc1Qw508d6qejxtdg4y5r3zarvary0c5xw7kv8f3t4', $error));
		$this->assertNotNull($error);

		// Checksum inválido em bc1
		$error = null;
		$this->assertFalse($valida->carteira_bitcoin('bc1qw508d6qejxtdg4y5r3zarvary0c5xw7kv8f3t5', $error));
		$this->assertStringContainsString('bc1', (string) $error);
	}

	public function testCarteiraBitcoinRejeitaLightningEPrefixoInvalido(): void
	{
		$valida = new ValidaRegras();
		$error = null;

		$this->assertFalse($valida->carteira_bitcoin('lnurl1dp68gurn8ghj7mrww4exctn', $error));
		$this->assertStringContainsString('Lightning', (string) $error);

		$error = null;
		$this->assertFalse($valida->carteira_bitcoin('lnbc10u1p3example', $error));
		$this->assertStringContainsString('Lightning', (string) $error);

		$error = null;
		$this->assertFalse($valida->carteira_bitcoin('0x742d35Cc6634C0532925a3b844Bc454e4438f44e', $error));
		$this->assertStringContainsString('1, 3 ou bc1', (string) $error);
	}

	public function testGerenciadorTextos(): void
	{
		$gerenciador = new GerenciadorTextos();

		$this->assertFalse($gerenciador->contaPalavras(null));
		$this->assertSame(0, $gerenciador->contaPalavras(''));
		$this->assertSame(3, $gerenciador->contaPalavras('Liberdade econômica sempre'));

		$this->assertSame('VISAO LIBERTARIA 2026', $gerenciador->simplificaString('  Visão Libertária! 2026  ', true));
		$this->assertSame('visao libertaria 2026', $gerenciador->simplificaString('  Visão Libertária! 2026  ', false));
	}
}

<?php

namespace Tests\Unit;

use App\Support\Totp;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    private const SEGREDO_RFC = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'; // "12345678901234567890"

    public function test_vetor_oficial_da_rfc_6238_com_8_digitos(): void
    {
        $this->assertSame('94287082', Totp::codigo(self::SEGREDO_RFC, 59, 30, 8, 'sha1'));
        $this->assertSame('07081804', Totp::codigo(self::SEGREDO_RFC, 1111111109, 30, 8, 'sha1'));
    }

    public function test_sha256_e_sha512_seguem_a_rfc(): void
    {
        $segredoSha256 = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQGEZA';
        $segredoSha512 = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQGEZDGNA';

        $this->assertSame('46119246', Totp::codigo($segredoSha256, 59, 30, 8, 'sha256'));
        $this->assertSame('90693936', Totp::codigo($segredoSha512, 59, 30, 8, 'sha512'));
    }

    public function test_base32_ignora_espacos_e_maiusculas(): void
    {
        $this->assertSame(Totp::base32Decodificar(self::SEGREDO_RFC), Totp::base32Decodificar('gezd gnbv gy3t qojq gezd gnbv gy3t qojq'));
    }

    public function test_base32_invalido_falha(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Totp::base32Decodificar('ABC1');
    }

    public function test_le_uri_otpauth_com_emissor_e_parametros(): void
    {
        $dados = Totp::lerUri('otpauth://totp/Tribunal%20X:ana%40escritorio.com?secret=JBSWY3DPEHPK3PXP&issuer=Tribunal%20X&digits=8&period=60&algorithm=SHA256');

        $this->assertSame('Tribunal X', $dados['emissor']);
        $this->assertSame('ana@escritorio.com', $dados['conta']);
        $this->assertSame('JBSWY3DPEHPK3PXP', $dados['segredo']);
        $this->assertSame(8, $dados['digitos']);
        $this->assertSame(60, $dados['periodo']);
        $this->assertSame('sha256', $dados['algoritmo']);
    }

    public function test_recusa_uri_que_nao_e_totp(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Totp::lerUri('https://exemplo.com/?secret=JBSWY3DPEHPK3PXP');
    }

    public function test_segundos_restantes_no_periodo(): void
    {
        $this->assertSame(1, Totp::segundosRestantes(59, 30));
        $this->assertSame(30, Totp::segundosRestantes(60, 30));
    }
}

<?php

namespace Tests\Unit;

use App\Support\NumeroCnj;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NumeroCnjTest extends TestCase
{
    /**
     * @return array<string, array{0: string}>
     */
    public static function numerosValidos(): array
    {
        return [
            'com máscara (TJSP)' => ['0001234-03.2026.8.26.0100'],
            'sem máscara (TJSP)' => ['00012340320268260100'],
            'Justiça do Trabalho' => ['1000001-46.2024.5.02.0001'],
            'Justiça Federal' => ['5012345-95.2023.4.04.7100'],
            'máscara com espaços' => [' 5012345 95 2023 4 04 7100 '],
        ];
    }

    #[DataProvider('numerosValidos')]
    public function test_aceita_numero_valido_com_ou_sem_mascara(string $numero): void
    {
        $this->assertTrue(NumeroCnj::valido($numero));
    }

    /**
     * @return array<string, array{0: ?string}>
     */
    public static function numerosInvalidos(): array
    {
        return [
            'dígito verificador errado' => ['0001234-04.2026.8.26.0100'],
            'um dígito trocado no meio' => ['0001234-03.2026.8.26.0101'],
            'dígitos a menos' => ['0001234-03.2026.8.26.010'],
            'dígitos a mais' => ['0001234-03.2026.8.26.01000'],
            'letras no lugar de números' => ['000123A-03.2026.8.26.0100'],
            'vazio' => [''],
            'nulo' => [null],
        ];
    }

    #[DataProvider('numerosInvalidos')]
    public function test_recusa_numero_invalido(?string $numero): void
    {
        $this->assertFalse(NumeroCnj::valido($numero));
    }

    public function test_normaliza_para_20_digitos_sem_mascara(): void
    {
        $this->assertSame('00012340320268260100', NumeroCnj::normalizar('0001234-03.2026.8.26.0100'));
        $this->assertNull(NumeroCnj::normalizar('123'));
    }

    public function test_formata_com_a_mascara_do_cnj(): void
    {
        $this->assertSame('0001234-03.2026.8.26.0100', NumeroCnj::formatar('00012340320268260100'));
        $this->assertNull(NumeroCnj::formatar('123'));
    }

    public function test_calcula_digito_verificador_com_zero_a_esquerda(): void
    {
        $this->assertSame('03', NumeroCnj::digitoVerificador('00012349920268260100'));
    }
}

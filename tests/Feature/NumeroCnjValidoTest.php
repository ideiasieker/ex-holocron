<?php

namespace Tests\Feature;

use App\Rules\NumeroCnjValido;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class NumeroCnjValidoTest extends TestCase
{
    public function test_regra_aceita_numero_valido(): void
    {
        $validacao = Validator::make(
            ['numero_cnj' => '0001234-03.2026.8.26.0100'],
            ['numero_cnj' => ['required', new NumeroCnjValido]],
        );

        $this->assertTrue($validacao->passes());
    }

    public function test_regra_explica_quando_faltam_digitos(): void
    {
        $validacao = Validator::make(
            ['numero_cnj' => '0001234-03.2026'],
            ['numero_cnj' => [new NumeroCnjValido]],
        );

        $this->assertTrue($validacao->fails());
        $this->assertStringContainsString('20 dígitos', $validacao->errors()->first('numero_cnj'));
    }

    public function test_regra_explica_quando_o_digito_verificador_nao_confere(): void
    {
        $validacao = Validator::make(
            ['numero_cnj' => '0001234-04.2026.8.26.0100'],
            ['numero_cnj' => [new NumeroCnjValido]],
        );

        $this->assertTrue($validacao->fails());
        $this->assertStringContainsString('dígitos verificadores', $validacao->errors()->first('numero_cnj'));
    }
}

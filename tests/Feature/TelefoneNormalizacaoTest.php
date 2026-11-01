<?php

namespace Tests\Feature;

use App\Models\ContatoTelefone;
use PHPUnit\Framework\TestCase;

class TelefoneNormalizacaoTest extends TestCase
{
    public function test_remove_zero_de_tronco_e_55_do_pais_junto_do_ddd(): void
    {
        $this->assertSame('22999420015', ContatoTelefone::normalizarNumero('05522999420015'));
        $this->assertSame('22999420015', ContatoTelefone::normalizarNumero('(22) 99942-0015'));
        $this->assertSame('2133334444', ContatoTelefone::normalizarNumero('(21) 3333-4444'));
        $this->assertSame('5533334444', ContatoTelefone::normalizarNumero('5533334444'));
    }
}

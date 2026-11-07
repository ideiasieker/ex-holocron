<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class IpConfiavelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/teste-ip-cliente', fn (Request $request) => $request->ip());
    }

    public function test_cabecalho_forjado_de_origem_desconhecida_e_ignorado(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7', 'HTTP_X_FORWARDED_FOR' => '9.9.9.9'])
            ->get('/teste-ip-cliente')
            ->assertSee('198.51.100.7');
    }

    public function test_traefik_interno_passa_o_ip_real_do_cliente_pelo_x_forwarded_for(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '10.11.28.10', 'HTTP_X_FORWARDED_FOR' => '201.10.20.30, 173.245.48.10'])
            ->get('/teste-ip-cliente')
            ->assertSee('201.10.20.30');
    }
}

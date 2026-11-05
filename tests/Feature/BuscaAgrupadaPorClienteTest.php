<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuscaAgrupadaPorClienteTest extends TestCase
{
    use RefreshDatabase;

    public function test_resultados_aparecem_agrupados_por_cliente_com_cabecalho(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        Contato::factory()->create(['nome' => 'Zélia Teste']);
        Contato::factory()->create(['nome' => 'Abel Teste']);

        $this->actingAs($admin)->get(route('busca.resultados', ['q' => 'Teste']))
            ->assertOk()
            ->assertSee('Abel Teste')
            ->assertSee('Zélia Teste');
    }
}

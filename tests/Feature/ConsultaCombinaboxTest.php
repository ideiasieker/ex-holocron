<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsultaCombinaboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_tribunal_e_uf_da_consulta_sao_campos_de_busca_com_lista(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->get(route('processos.consulta'))
            ->assertOk()
            ->assertSee('role="combobox"', false)
            ->assertSee('name="tribunal"', false)
            ->assertSee('Processo individual', false)
            ->assertSee('OAB (lote)', false)
            ->assertDontSee('<select id="tribunal_individual"', false)
            ->assertDontSee('<select id="uf"', false);
    }
}

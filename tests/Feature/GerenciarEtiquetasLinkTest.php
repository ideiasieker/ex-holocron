<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GerenciarEtiquetasLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_seletor_mostra_o_link_para_gerenciar_etiquetas_a_quem_pode_configurar(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($administrador)->get(route('tarefas.create'))
            ->assertOk()
            ->assertSee(route('configuracoes.listas.index', 'etiquetas'), false)
            ->assertSee('Gerenciar etiquetas');
    }

    public function test_quem_nao_configura_nao_ve_o_link(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->get(route('tarefas.create'))
            ->assertOk()
            ->assertDontSee(route('configuracoes.listas.index', 'etiquetas'), false);
    }
}

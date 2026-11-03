<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TituloFormulariosLightboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_nova_tarefa_aberta_em_janela_mostra_o_titulo_e_a_etiqueta(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($administrador)->get(route('tarefas.create', ['embed' => 1]))
            ->assertOk()
            ->assertSee('<h1', false)
            ->assertSee('Adicionar Tarefa')
            ->assertSee('Etiquetas');
    }

    public function test_novo_evento_aberto_em_janela_mostra_o_titulo(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($administrador)->get(route('eventos.create', ['embed' => 1]))
            ->assertOk()
            ->assertSee('<h1', false)
            ->assertSee('Adicionar Evento');
    }

    public function test_nova_audiencia_aberta_em_janela_mostra_o_titulo(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($administrador)->get(route('audiencias.create', ['embed' => 1]))
            ->assertOk()
            ->assertSee('<h1', false)
            ->assertSee('Nova Audiência');
    }
}

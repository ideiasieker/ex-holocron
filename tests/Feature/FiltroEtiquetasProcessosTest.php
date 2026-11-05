<?php

namespace Tests\Feature;

use App\Models\Etiqueta;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FiltroEtiquetasProcessosTest extends TestCase
{
    use RefreshDatabase;

    public function test_filtra_so_os_processos_com_as_etiquetas_escolhidas(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $etiqueta = Etiqueta::query()->create(['nome' => 'Urgente', 'cor' => '#FF0000', 'tipo' => 'geral', 'mostrar_em' => ['processo'], 'ativo' => true, 'criado_por' => $admin->id]);
        $marcado = Processo::factory()->create(['tipo_acao' => 'Marcado']);
        $outro = Processo::factory()->create(['tipo_acao' => 'Sem etiqueta']);
        $marcado->etiquetas()->attach($etiqueta->id);

        $this->actingAs($admin)->get(route('processos.index', ['etiquetas' => [$etiqueta->id]]))
            ->assertOk()
            ->assertSee(route('processos.show', $marcado))
            ->assertDontSee(route('processos.show', $outro));
    }
}

<?php

namespace Tests\Feature;

use App\Enums\MostrarEtiquetaEm;
use App\Models\Etiqueta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class EtiquetaSelecaoPorCliqueTest extends TestCase
{
    use RefreshDatabase;

    public function test_formulario_so_escolhe_etiquetas_existentes_por_clique(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        Etiqueta::query()->create(['nome' => 'Urgente', 'cor' => '#A8A254', 'tipo' => 'geral', 'ativo' => true, 'mostrar_em' => null]);

        $this->actingAs($admin)->get(route('tarefas.create'))
            ->assertOk()
            ->assertSee('Urgente')
            ->assertSee('name="etiquetas[]"', false)
            ->assertDontSee('name="etiquetas_novas"', false);
    }

    public function test_componente_mostra_so_as_etiquetas_do_tipo_do_registro(): void
    {
        Etiqueta::query()->create(['nome' => 'Só processo', 'cor' => '#A8A254', 'tipo' => 'geral', 'ativo' => true, 'mostrar_em' => [MostrarEtiquetaEm::Processo->value]]);

        $html = view('components.etiquetas', ['em' => 'tarefa'])->with('errors', new ViewErrorBag)->render();

        $this->assertStringNotContainsString('Só processo', $html);
    }
}

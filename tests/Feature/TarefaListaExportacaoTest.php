<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TarefaListaExportacaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_de_tarefas_e_tabelada_e_exporta_csv(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($usuario)->get(route('tarefas.index', ['exibir' => 'lista']))
            ->assertOk()
            ->assertSee('aria-label="Exportar em CSV"', false)
            ->assertDontSee('>Exportar CSV<', false)
            ->assertSee('Prioridade');

        $resposta = $this->actingAs($usuario)->get(route('tarefas.index', ['exibir' => 'lista', 'formato' => 'csv']));
        $resposta->assertOk();
        $resposta->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Tarefa;Status;Prioridade', $resposta->streamedContent());
    }
}

<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\SituacaoTarefa;
use App\Models\Tarefa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TarefaDesmarcarFeitaTest extends TestCase
{
    use RefreshDatabase;

    public function test_responsavel_ve_o_botao_desmarcar_feita_e_ele_volta_a_pendente(): void
    {
        $responsavel = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $tarefa = Tarefa::factory()->create(['situacao' => SituacaoTarefa::Feita, 'data' => today()->addDays(30)]);
        $tarefa->responsaveis()->attach($responsavel);

        $this->actingAs($responsavel)->get(route('inicio'))
            ->assertOk()
            ->assertSee('Desmarcar como feita');

        $this->actingAs($responsavel)
            ->post(route('tarefas.pendente', $tarefa), ['voltar' => '/?filtrado=1'])
            ->assertRedirect('/?filtrado=1');

        $this->assertSame(SituacaoTarefa::Pendente, $tarefa->fresh()->situacao);
    }

    public function test_filtro_mostra_desmarcar_todos_quando_todos_estao_marcados(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->get(route('inicio', ['filtrado' => 1, 'responsavel' => [$usuario->id], 'situacao' => ['atrasada', 'concluida', 'feita', 'pendente']]))
            ->assertOk()
            ->assertSee('Desmarcar todos');

        $this->actingAs($usuario)->get(route('inicio'))
            ->assertOk()
            ->assertSee('Marcar todos');
    }
}

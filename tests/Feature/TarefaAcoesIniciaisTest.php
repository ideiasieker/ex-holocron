<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\SituacaoTarefa;
use App\Enums\TipoEtiqueta;
use App\Models\Etiqueta;
use App\Models\Tarefa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TarefaAcoesIniciaisTest extends TestCase
{
    use RefreshDatabase;

    public function test_troca_os_responsaveis_da_tarefa(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $novo = User::factory()->semDoisFatores()->create();
        $tarefa = $this->tarefa($administrador);

        $this->actingAs($administrador)
            ->post(route('tarefas.responsaveis', $tarefa), ['responsaveis' => [$novo->id]])
            ->assertSessionHasNoErrors();

        $this->assertSame([$novo->id], $tarefa->fresh()->responsaveis()->pluck('users.id')->all());
    }

    public function test_troca_de_responsaveis_exige_pelo_menos_um(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $tarefa = $this->tarefa($administrador);

        $this->actingAs($administrador)
            ->post(route('tarefas.responsaveis', $tarefa), ['responsaveis' => []])
            ->assertSessionHasErrors('responsaveis', null, 'acao');
    }

    public function test_reagenda_para_hoje_amanha_e_proxima_segunda(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $tarefa = $this->tarefa($administrador);

        $this->actingAs($administrador)->post(route('tarefas.reagendar', $tarefa), ['opcao' => 'hoje'])->assertSessionHasNoErrors();
        $this->assertTrue($tarefa->fresh()->data->isToday());

        $this->actingAs($administrador)->post(route('tarefas.reagendar', $tarefa), ['opcao' => 'amanha'])->assertSessionHasNoErrors();
        $this->assertTrue($tarefa->fresh()->data->isSameDay(today()->addDay()));

        $this->actingAs($administrador)->post(route('tarefas.reagendar', $tarefa), ['opcao' => 'proxima_segunda'])->assertSessionHasNoErrors();
        $this->assertTrue($tarefa->fresh()->data->isMonday());
        $this->assertTrue($tarefa->fresh()->data->isFuture());
    }

    public function test_reagenda_para_data_escolhida(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $tarefa = $this->tarefa($administrador);

        $this->actingAs($administrador)
            ->post(route('tarefas.reagendar', $tarefa), ['opcao' => 'data', 'data' => '2027-03-15'])
            ->assertSessionHasNoErrors();

        $this->assertSame('2027-03-15', $tarefa->fresh()->data->toDateString());
    }

    public function test_reagendar_concluida_nao_altera_a_data(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $tarefa = $this->tarefa($administrador, ['situacao' => SituacaoTarefa::Concluida]);
        $dataAntes = $tarefa->data->toDateString();

        $this->actingAs($administrador)->post(route('tarefas.reagendar', $tarefa), ['opcao' => 'hoje'])
            ->assertSessionHasErrors('acao', null, 'acao');

        $this->assertSame($dataAntes, $tarefa->fresh()->data->toDateString());
    }

    public function test_adiciona_e_retira_etiquetas_cadastradas(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $tarefa = $this->tarefa($administrador);
        $etiqueta = Etiqueta::query()->create(['nome' => 'Urgente', 'cor' => '#8A8444', 'tipo' => TipoEtiqueta::Geral, 'mostrar_em' => null, 'ativo' => true]);

        $this->actingAs($administrador)
            ->post(route('tarefas.etiquetas', $tarefa), ['etiquetas' => [$etiqueta->id]])
            ->assertSessionHasNoErrors();
        $this->assertSame([$etiqueta->id], $tarefa->fresh()->etiquetas->pluck('id')->all());

        $this->actingAs($administrador)->post(route('tarefas.etiquetas', $tarefa), [])->assertSessionHasNoErrors();
        $this->assertSame([], $tarefa->fresh()->etiquetas->pluck('id')->all());
    }

    public function test_exclusao_definitiva_so_para_administrador(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $tarefa = $this->tarefa($administrador);

        $this->actingAs($advogado)
            ->post(route('tarefas.excluir-definitivamente', $tarefa), ['motivo' => 'Teste'])
            ->assertForbidden();
        $this->assertDatabaseHas('tarefas', ['id' => $tarefa->id]);

        $this->actingAs($administrador)
            ->post(route('tarefas.excluir-definitivamente', $tarefa), ['motivo' => 'Lançada por engano'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('tarefas', ['id' => $tarefa->id]);
        $this->assertDatabaseHas('solicitacoes_exclusao', ['referencia_id' => $tarefa->id, 'motivo' => 'Lançada por engano']);
    }

    public function test_exclusao_definitiva_exige_motivo(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $tarefa = $this->tarefa($administrador);

        $this->actingAs($administrador)
            ->post(route('tarefas.excluir-definitivamente', $tarefa), ['motivo' => ''])
            ->assertSessionHasErrors('motivo', null, 'acao');
        $this->assertDatabaseHas('tarefas', ['id' => $tarefa->id]);
    }

    public function test_inicio_mostra_os_icones_de_acao_e_a_lixeira_so_para_administrador(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $this->tarefa($administrador, ['descricao' => 'Revisar petição']);
        $this->tarefa($advogado, ['descricao' => 'Outra']);

        $this->actingAs($administrador)->get(route('inicio'))
            ->assertOk()
            ->assertSee('Excluir definitivamente');

        $this->actingAs($advogado)->get(route('inicio'))
            ->assertOk()
            ->assertDontSee('Excluir definitivamente');
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function tarefa(User $responsavel, array $dados = []): Tarefa
    {
        $tarefa = Tarefa::factory()->create([
            'situacao' => SituacaoTarefa::Pendente,
            'data' => today()->addDays(30),
            ...$dados,
        ]);
        $tarefa->responsaveis()->attach($responsavel);

        return $tarefa;
    }
}

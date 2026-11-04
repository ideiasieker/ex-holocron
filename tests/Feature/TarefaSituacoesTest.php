<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\PrioridadeTarefa;
use App\Enums\SituacaoTarefa;
use App\Models\ListaTarefa;
use App\Models\Processo;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\Tarefas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TarefaSituacoesTest extends TestCase
{
    use RefreshDatabase;

    private User $responsavel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->responsavel = User::factory()->create(['perfil' => Perfil::Advogado]);
    }

    public function test_situacoes_gravadas_sao_pendente_feita_e_concluida(): void
    {
        $this->assertSame(['pendente', 'feita', 'concluida'], array_column(SituacaoTarefa::cases(), 'value'));
    }

    public function test_atrasada_e_pendente_com_data_passada_e_nao_e_gravada(): void
    {
        $atrasada = $this->tarefa(['data' => today()->subDay()]);
        $feitaComDataPassada = $this->tarefa(['data' => today()->subDay()]);
        app(Tarefas::class)->marcarFeita($feitaComDataPassada, $this->responsavel);

        $this->assertTrue($atrasada->fresh()->estaAtrasada());
        $this->assertFalse($feitaComDataPassada->fresh()->estaAtrasada());
    }

    public function test_responsavel_marca_feita_e_advogado_principal_conclui(): void
    {
        $principal = User::factory()->create(['perfil' => Perfil::AdvogadoPrincipal]);
        $tarefa = $this->tarefa();

        app(Tarefas::class)->marcarFeita($tarefa, $this->responsavel);
        $this->assertSame(SituacaoTarefa::Feita, $tarefa->fresh()->situacao);

        app(Tarefas::class)->concluir($tarefa->fresh(), $principal);
        $this->assertSame(SituacaoTarefa::Concluida, $tarefa->fresh()->situacao);
        $this->assertTrue($tarefa->fresh()->encerrada());
    }

    public function test_nao_existe_rota_para_iniciar_nem_cancelar(): void
    {
        $this->assertFalse(app('router')->has('tarefas.iniciar'));
        $this->assertFalse(app('router')->has('tarefas.cancelar'));
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function tarefa(array $dados = []): Tarefa
    {
        return app(Tarefas::class)->criar([
            'descricao' => 'Elaborar contestação',
            'data' => today()->addDays(5),
            'lista_id' => ListaTarefa::query()->create(['nome' => 'Prazos '.uniqid()])->id,
            'prioridade' => PrioridadeTarefa::Alta,
            'processo_id' => Processo::factory()->create()->id,
            ...$dados,
        ], [$this->responsavel->id], $this->responsavel);
    }
}

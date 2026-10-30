<?php

namespace Tests\Feature;

use App\Enums\AcaoAuditoria;
use App\Enums\OrigemTarefa;
use App\Enums\Perfil;
use App\Enums\PrioridadeTarefa;
use App\Enums\SituacaoAudiencia;
use App\Enums\SituacaoTarefa;
use App\Enums\TipoHonorario;
use App\Models\Atendimento;
use App\Models\AtendimentoProposta;
use App\Models\Audiencia;
use App\Models\Caso;
use App\Models\Contato;
use App\Models\ListaTarefa;
use App\Models\LogAuditoria;
use App\Models\Processo;
use App\Models\Tarefa;
use App\Models\User;
use App\Notifications\TarefaAguardandoConferencia;
use App\Services\Cronometro;
use App\Services\FluxoJuridico;
use App\Services\Remarcacoes;
use App\Services\Tarefas;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class TarefasAudienciasTimesheetTest extends TestCase
{
    use RefreshDatabase;

    private Tarefas $tarefas;

    private User $responsavel;

    private User $principal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tarefas = app(Tarefas::class);
        $this->responsavel = User::factory()->create(['perfil' => Perfil::Advogado]);
        $this->principal = User::factory()->create(['perfil' => Perfil::AdvogadoPrincipal]);
    }

    private function novaTarefa(array $dados = []): Tarefa
    {
        return $this->tarefas->criar([
            'descricao' => 'Elaborar contestação',
            'data' => today()->addDays(5),
            'lista_id' => ListaTarefa::query()->create(['nome' => 'Prazos '.uniqid()])->id,
            'prioridade' => PrioridadeTarefa::Alta,
            'processo_id' => Processo::factory()->create()->id,
            ...$dados,
        ], [$this->responsavel->id], $this->responsavel);
    }

    public function test_ciclo_completo_da_tarefa_com_dupla_checagem(): void
    {
        Notification::fake();
        $administrador = User::factory()->administrador()->create();
        $tarefa = $this->novaTarefa();

        $this->assertSame(SituacaoTarefa::Pendente, $tarefa->situacao);

        $this->tarefas->iniciar($tarefa, $this->responsavel);
        $this->tarefas->marcarFeita($tarefa, $this->responsavel);

        $this->assertSame(SituacaoTarefa::Feita, $tarefa->fresh()->situacao);
        Notification::assertSentTo([$administrador, $this->principal], TarefaAguardandoConferencia::class);
        Notification::assertNotSentTo($this->responsavel, TarefaAguardandoConferencia::class);

        $this->tarefas->concluir($tarefa, $this->principal);

        $tarefa->refresh();
        $this->assertSame(SituacaoTarefa::Concluida, $tarefa->situacao);
        $this->assertTrue($tarefa->concluidaPor->is($this->principal));

        // A primeira conclusão encerra a conferência para os demais (D-53).
        try {
            $this->tarefas->concluir($tarefa, $administrador);
            $this->fail('Tarefa concluída duas vezes.');
        } catch (LogicException $erro) {
            $this->assertStringContainsString($this->principal->name, $erro->getMessage());
        }
    }

    public function test_so_responsavel_marca_feita_e_so_admin_ou_principal_conclui(): void
    {
        $tarefa = $this->novaTarefa();
        $outro = User::factory()->create(['perfil' => Perfil::Advogado]);

        try {
            $this->tarefas->marcarFeita($tarefa, $outro);
            $this->fail('Quem não é responsável marcou como feita.');
        } catch (AuthorizationException) {
        }

        $this->tarefas->marcarFeita($tarefa, $this->responsavel);

        $this->expectException(AuthorizationException::class);

        $this->tarefas->concluir($tarefa, $this->responsavel);
    }

    public function test_tarefa_feita_volta_a_pendente_por_envolvido(): void
    {
        $tarefa = $this->novaTarefa();
        $this->tarefas->marcarFeita($tarefa, $this->responsavel);

        $this->tarefas->voltarParaPendente($tarefa, $this->responsavel);

        $this->assertSame(SituacaoTarefa::Pendente, $tarefa->fresh()->situacao);
        $this->assertNull($tarefa->fresh()->feita_por);
    }

    public function test_concluida_so_e_reaberta_por_admin_ou_principal_com_motivo_e_auditoria(): void
    {
        $tarefa = $this->novaTarefa();
        $this->tarefas->marcarFeita($tarefa, $this->responsavel);
        $this->tarefas->concluir($tarefa, $this->principal);

        try {
            $this->tarefas->reabrir($tarefa->fresh(), $this->responsavel, 'Faltou anexar documento.');
            $this->fail('Advogado reabriu tarefa concluída.');
        } catch (AuthorizationException) {
        }

        $this->tarefas->reabrir($tarefa->fresh(), $this->principal, 'Faltou anexar documento.');

        $this->assertSame(SituacaoTarefa::Pendente, $tarefa->fresh()->situacao);
        $this->assertTrue(
            LogAuditoria::query()->where('acao', AcaoAuditoria::Editar)->where('entidade', 'tarefas')->where('entidade_id', $tarefa->id)->get()
                ->contains(fn (LogAuditoria $registro): bool => $registro->dados_depois === ['tarefa' => 'reaberta', 'motivo' => 'Faltou anexar documento.']),
        );
    }

    public function test_cancelar_exige_motivo_e_permissao(): void
    {
        $tarefa = $this->novaTarefa();
        $outro = User::factory()->create(['perfil' => Perfil::Estagiario]);

        try {
            $this->tarefas->cancelar($tarefa, $outro, 'Não precisa mais.');
            $this->fail('Estagiário que não criou cancelou a tarefa.');
        } catch (AuthorizationException) {
        }

        try {
            $this->tarefas->cancelar($tarefa, $this->responsavel, ' ');
            $this->fail('Cancelou sem motivo.');
        } catch (LogicException) {
        }

        $this->tarefas->cancelar($tarefa, $this->responsavel, 'Cliente desistiu.');

        $tarefa->refresh();
        $this->assertSame(SituacaoTarefa::Cancelada, $tarefa->situacao);
        $this->assertSame('Cliente desistiu.', $tarefa->motivo_cancelamento);
        $this->assertNotSoftDeleted($tarefa);
    }

    public function test_tarefa_tem_ao_menos_um_responsavel_e_no_maximo_um_vinculo(): void
    {
        try {
            $this->tarefas->criar(['descricao' => 'X', 'data' => today(), 'lista_id' => ListaTarefa::query()->create(['nome' => 'A'])->id, 'prioridade' => PrioridadeTarefa::Baixa], [], $this->responsavel);
            $this->fail('Tarefa sem responsável.');
        } catch (LogicException) {
        }

        $this->expectException(InvalidArgumentException::class);

        $this->novaTarefa(['caso_id' => Caso::factory()->create()->id]);
    }

    public function test_tarefa_avulsa_e_atraso(): void
    {
        $tarefa = $this->novaTarefa(['processo_id' => null, 'data' => today()->subDay()]);

        $this->assertNull($tarefa->processo_id);
        $this->assertTrue($tarefa->estaAtrasada());
    }

    public function test_aceite_da_proposta_cria_caso_e_tarefa_inicial_de_15_dias(): void
    {
        $this->seed(QualificacoesSeeder::class);
        $outroResponsavel = User::factory()->create();
        $cliente = Contato::factory()->create();
        $atendimento = Atendimento::factory()->create();
        $atendimento->contatos()->attach($cliente->id, ['principal' => true]);
        $atendimento->responsaveis()->attach([$this->responsavel->id, $outroResponsavel->id]);
        $proposta = AtendimentoProposta::query()->create([
            'atendimento_id' => $atendimento->id, 'versao' => 1, 'tipo_honorario' => TipoHonorario::Inicial, 'valor' => 3000,
        ]);

        $caso = app(FluxoJuridico::class)->aceitarProposta($proposta, $this->principal);

        $this->assertNotNull($proposta->fresh()->aceita_em);
        $this->assertTrue($caso->atendimento->is($atendimento));

        $inicial = Tarefa::query()->where('caso_id', $caso->id)->sole();
        $this->assertSame(OrigemTarefa::Inicial, $inicial->origem);
        $this->assertSame('Inicial', $inicial->descricao);
        $this->assertSame(PrioridadeTarefa::Alta, $inicial->prioridade);
        $this->assertSame('Iniciais', $inicial->lista->nome);
        $this->assertSame(today()->addDays(15)->toDateString(), $inicial->data->toDateString());
        $this->assertEqualsCanonicalizing([$this->responsavel->id, $outroResponsavel->id], $inicial->responsaveis()->pluck('users.id')->all());

        $this->expectException(LogicException::class);

        app(FluxoJuridico::class)->aceitarProposta($proposta->fresh(), $this->principal);
    }

    public function test_audiencia_se_vincula_a_processo_ou_caso(): void
    {
        $audiencia = Audiencia::factory()->create();
        $this->assertNotNull($audiencia->codigo_publico);

        $this->expectException(InvalidArgumentException::class);

        Audiencia::factory()->create(['processo_id' => null]);
    }

    public function test_remarcacao_de_audiencia_aprovada_cria_nova_ligada_a_anterior(): void
    {
        $audiencia = Audiencia::factory()->create();
        $audiencia->responsaveis()->attach($this->responsavel->id);
        $remarcacoes = app(Remarcacoes::class);

        $solicitacao = $remarcacoes->solicitar($audiencia, ['data_hora' => '2026-12-10 09:30:00'], 'Conflito de pauta do juízo.', $this->responsavel);
        $this->assertSame('audiencia', $solicitacao->referencia_type);

        $remarcacoes->decidir($solicitacao, true, $this->principal);

        $this->assertSame(SituacaoAudiencia::Redesignada, $audiencia->fresh()->situacao);
        $nova = Audiencia::query()->where('audiencia_anterior_id', $audiencia->id)->sole();
        $this->assertSame('2026-12-10 09:30:00', $nova->data_hora->format('Y-m-d H:i:s'));
        $this->assertSame(SituacaoAudiencia::Designada, $nova->situacao);
        $this->assertNotSame($audiencia->codigo_publico, $nova->codigo_publico);
        $this->assertTrue($nova->responsaveis()->get()->contains($this->responsavel));
    }

    public function test_um_cronometro_ativo_por_usuario_e_horas_com_processo_ou_caso(): void
    {
        $cronometro = app(Cronometro::class);
        $tarefa = $this->novaTarefa();

        $registro = $cronometro->iniciar($this->responsavel, '', $tarefa);
        $this->assertSame($tarefa->processo_id, $registro->processo_id);
        $this->assertSame('Elaborar contestação', $registro->atividade);
        $this->assertTrue($cronometro->ativo($this->responsavel)->is($registro));

        try {
            $cronometro->iniciar($this->responsavel, 'Outra atividade', processo: Processo::factory()->create());
            $this->fail('Dois cronômetros ativos.');
        } catch (LogicException) {
        }

        $this->travel(25)->minutes();
        $parado = $cronometro->parar($this->responsavel);

        $this->assertSame(25, $parado->minutos);
        $this->assertNull($cronometro->ativo($this->responsavel));

        // Outro usuário tem o próprio cronômetro.
        $cronometro->iniciar($this->principal, 'Reunião', processo: Processo::factory()->create());
        $this->assertNotNull($cronometro->ativo($this->principal));

        $this->expectException(LogicException::class);

        $cronometro->lancar($this->responsavel, now()->subHour(), now(), 'Pesquisa sem referência');
    }
}

<?php

namespace Tests\Feature;

use App\Enums\AbrangenciaFeriado;
use App\Enums\GatilhoWorkflow;
use App\Enums\GrupoWorkflow;
use App\Enums\OrigemSugestao;
use App\Enums\OrigemTarefa;
use App\Enums\Perfil;
use App\Enums\SituacaoPublicacao;
use App\Enums\SituacaoSugestao;
use App\Enums\TipoAcaoWorkflow;
use App\Enums\TipoSugestao;
use App\Models\Area;
use App\Models\Contato;
use App\Models\Feriado;
use App\Models\ListaTarefa;
use App\Models\Prazo;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Models\SugestaoIa;
use App\Models\Tarefa;
use App\Models\User;
use App\Models\WorkflowExecucao;
use App\Models\WorkflowRegra;
use App\Notifications\Aviso;
use App\Services\FluxoJuridico;
use App\Services\FluxosDeTarefas;
use App\Services\MotorWorkflow;
use App\Services\Sugestoes;
use Database\Factories\ProcessoFactory;
use Database\Seeders\AreasSeeder;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use LogicException;
use Tests\TestCase;

class WorkflowESugestoesTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    private User $advogado;

    private FluxosDeTarefas $fluxos;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([QualificacoesSeeder::class, AreasSeeder::class]);
        $this->administrador = User::factory()->administrador()->create();
        $this->advogado = User::factory()->create(['perfil' => Perfil::Advogado]);
        $this->fluxos = app(FluxosDeTarefas::class);
    }

    /**
     * @param  array<string, mixed>  $parametros
     * @param  array<string, mixed>|null  $condicao
     */
    private function fluxo(GatilhoWorkflow $gatilho, TipoAcaoWorkflow $acao, array $parametros, ?array $condicao = null): WorkflowRegra
    {
        return $this->fluxos->criar(
            ['nome' => 'Fluxo '.$gatilho->value, 'grupo' => GrupoWorkflow::Juridico, 'gatilho' => $gatilho, 'condicao' => $condicao],
            [['tipo' => $acao, 'parametros' => $parametros]],
            $this->administrador,
        );
    }

    public function test_conversao_em_processo_cria_tarefa_automatica_para_os_responsaveis(): void
    {
        $regra = $this->fluxo(GatilhoWorkflow::CasoConvertido, TipoAcaoWorkflow::CriarTarefa, [
            'descricao' => 'Protocolar petição inicial',
            'dias' => 3,
            'prioridade' => 'urgente',
            'lista' => 'Protocolos',
        ]);

        $fluxo = app(FluxoJuridico::class);
        $caso = $fluxo->abrirCaso(Contato::factory()->create(), 'Ação trabalhista.', ['area_id' => Area::query()->first()->id]);
        $caso->responsaveis()->attach($this->advogado->id);

        $this->actingAs($this->advogado);
        $processo = $fluxo->converterEmProcesso($caso, ['numero_cnj' => ProcessoFactory::numeroCnjValido()]);

        $tarefa = Tarefa::query()->where('processo_id', $processo->id)->sole();
        $this->assertSame('Protocolar petição inicial', $tarefa->descricao);
        $this->assertSame(OrigemTarefa::Workflow, $tarefa->origem);
        $this->assertSame(today()->addDays(3)->toDateString(), $tarefa->data->toDateString());
        $this->assertSame(ListaTarefa::NOME_UNICA, $tarefa->lista->nome);
        $this->assertTrue($tarefa->responsaveis()->get()->contains($this->advogado));

        $execucao = $regra->execucoes()->sole();
        $this->assertSame([['acao' => 'criar_tarefa', 'tarefa_id' => $tarefa->id]], $execucao->resultado);
        $this->assertNull($execucao->erro);
    }

    public function test_condicao_filtra_o_evento(): void
    {
        $trabalhista = Area::query()->where('nome', 'Trabalhista')->sole();
        $civel = Area::query()->where('nome', 'Cível')->sole();
        $regra = $this->fluxo(GatilhoWorkflow::ProcessoCriado, TipoAcaoWorkflow::Notificar, [
            'perfis' => ['administrador'],
            'mensagem' => 'Novo processo trabalhista.',
        ], ['area_id' => $trabalhista->id]);

        Processo::factory()->create(['area_id' => $civel->id]);
        $this->assertSame(0, $regra->execucoes()->count());

        Processo::factory()->create(['area_id' => $trabalhista->id]);
        $this->assertSame(1, $regra->execucoes()->count());
        $this->assertSame([['acao' => 'notificar', 'notificados' => 1]], $regra->execucoes()->sole()->resultado);
    }

    public function test_fluxo_desligado_nao_executa_e_so_administrador_desliga(): void
    {
        $regra = $this->fluxo(GatilhoWorkflow::ProcessoCriado, TipoAcaoWorkflow::Notificar, ['mensagem' => 'Teste']);

        try {
            $this->fluxos->desligar($regra, User::factory()->create(['perfil' => Perfil::AdvogadoPrincipal]));
            $this->fail('Advogado Principal desligou o fluxo.');
        } catch (AuthorizationException) {
        }

        $this->fluxos->desligar($regra, $this->administrador);
        Processo::factory()->create();

        $this->assertSame(0, $regra->execucoes()->count());
        $this->assertSame($this->administrador->id, $regra->fresh()->desativado_por);

        $this->fluxos->religar($regra, $this->administrador);
        Processo::factory()->create();
        $this->assertSame(1, $regra->execucoes()->count());
    }

    public function test_so_administrador_cria_fluxo(): void
    {
        $this->expectException(AuthorizationException::class);

        $this->fluxos->criar(
            ['nome' => 'X', 'grupo' => GrupoWorkflow::Juridico, 'gatilho' => GatilhoWorkflow::ProcessoCriado],
            [['tipo' => TipoAcaoWorkflow::Notificar, 'parametros' => ['mensagem' => 'x']]],
            $this->advogado,
        );
    }

    public function test_fluxo_sugere_prazo_e_so_uma_pessoa_cria_o_prazo(): void
    {
        $this->fluxo(GatilhoWorkflow::PublicacaoRecebida, TipoAcaoWorkflow::SugerirPrazo, [
            'descricao' => 'Contestação',
            'dias' => 15,
        ]);
        $processo = Processo::factory()->create();

        $publicacao = Publicacao::factory()->create(['processo_id' => $processo->id]);

        $this->assertSame(0, Prazo::query()->count());
        $sugestao = SugestaoIa::query()->sole();
        $this->assertSame(TipoSugestao::Prazo, $sugestao->tipo);
        $this->assertSame(OrigemSugestao::Workflow, $sugestao->origem);
        $this->assertSame(SituacaoSugestao::Pendente, $sugestao->situacao);
        $this->assertSame($publicacao->id, $sugestao->dados_propostos['publicacao_id']);
        // Margem de 2 dias (D48): 15 dias legais viram 13 na sugestão.
        $this->assertSame(15, $sugestao->dados_propostos['dias_legais']);
        $this->assertSame(13, $sugestao->dados_propostos['dias']);

        $sugestoes = app(Sugestoes::class);

        try {
            $sugestoes->aceitar($sugestao, $this->advogado);
            $this->fail('Prazo confirmado sem responsável e datas.');
        } catch (LogicException $erro) {
            $this->assertStringContainsString('responsável', $erro->getMessage());
            $this->assertSame(0, Prazo::query()->count());
        }

        $sugestoes->aceitar($sugestao->fresh(), $this->advogado, [
            'responsavel_id' => $this->advogado->id,
            'data_inicio' => '2026-11-03',
            'data_fim' => '2026-11-24',
        ]);

        $prazo = Prazo::query()->sole();
        $this->assertSame($processo->id, $prazo->processo_id);
        $this->assertSame($publicacao->id, $prazo->publicacao_id);
        $this->assertSame(SituacaoPublicacao::Tratada, $publicacao->fresh()->situacao);

        $sugestao->refresh();
        $this->assertSame(SituacaoSugestao::Editada, $sugestao->situacao);
        $this->assertTrue($sugestao->resultado->is($prazo));
        $this->assertSame($this->advogado->id, $sugestao->revisado_por);
    }

    public function test_sugestao_de_prazo_vence_dois_dias_antes_do_prazo_legal(): void
    {
        $sugestoes = app(Sugestoes::class);
        $processo = Processo::factory()->create();

        // 24/11/2026 é terça-feira: 2 dias úteis antes é sexta, 20/11.
        $uteis = $sugestoes->registrar($processo, TipoSugestao::Prazo, OrigemSugestao::Ia, 'Contestação', [
            'dias' => 15, 'tipo_contagem' => 'dias_uteis', 'data_inicio' => '2026-11-03', 'data_fim' => '2026-11-24',
        ]);

        $this->assertSame('2026-11-20', $uteis->dados_propostos['data_fim']);
        $this->assertSame('2026-11-24', $uteis->dados_propostos['data_fim_legal']);
        $this->assertSame(13, $uteis->dados_propostos['dias']);
        $this->assertSame(15, $uteis->dados_propostos['dias_legais']);
        $this->assertSame(2, $uteis->dados_propostos['margem_dias_uteis']);

        // Prazo em dias corridos também volta 2 dias úteis: de terça para sexta (4 dias corridos).
        $corridos = $sugestoes->registrar($processo, TipoSugestao::Prazo, OrigemSugestao::Ia, 'Prazo contratual', [
            'dias' => 14, 'tipo_contagem' => 'dias_corridos', 'data_inicio' => '2026-11-10', 'data_fim' => '2026-11-24',
        ]);

        $this->assertSame('2026-11-20', $corridos->dados_propostos['data_fim']);
        $this->assertSame(10, $corridos->dados_propostos['dias']);

        // Feriado nacional cadastrado (20/11) não conta como dia útil: a sugestão vai para quinta, 19/11.
        Feriado::factory()->create(['data' => '2026-11-20', 'descricao' => 'Dia da Consciência Negra']);
        // Feriado só de outro tribunal não interfere.
        Feriado::factory()->create(['data' => '2026-11-19', 'abrangencia' => AbrangenciaFeriado::Tribunal, 'tribunal' => 'TJSP', 'descricao' => 'Feriado local']);

        $comFeriado = $sugestoes->registrar($processo, TipoSugestao::Prazo, OrigemSugestao::Ia, 'Réplica', [
            'dias' => 15, 'tipo_contagem' => 'dias_uteis', 'data_inicio' => '2026-11-03', 'data_fim' => '2026-11-24',
        ]);

        $this->assertSame('2026-11-19', $comFeriado->dados_propostos['data_fim']);

        // Confirmado sem ajuste de datas, o prazo nasce com a margem.
        $sugestoes->aceitar($uteis->fresh(), $this->advogado, ['responsavel_id' => $this->advogado->id]);
        $prazo = Prazo::query()->sole();
        $this->assertSame('2026-11-20', $prazo->data_fim->toDateString());
        $this->assertSame(13, $prazo->dias);
    }

    public function test_sugestao_da_ia_pode_ser_descartada_e_nao_e_revisada_duas_vezes(): void
    {
        $sugestoes = app(Sugestoes::class);
        $sugestao = $sugestoes->registrar(Processo::factory()->create(), TipoSugestao::Prazo, OrigemSugestao::Ia, 'Prazo de 5 dias para manifestação.');

        $sugestoes->rejeitar($sugestao, $this->advogado, 'Prazo já cadastrado.');

        $this->assertSame(SituacaoSugestao::Rejeitada, $sugestao->fresh()->situacao);
        $this->assertSame(0, Prazo::query()->count());

        $this->expectException(LogicException::class);

        $sugestoes->aceitar($sugestao->fresh(), $this->advogado, ['responsavel_id' => $this->advogado->id, 'data_inicio' => '2026-11-03', 'data_fim' => '2026-11-10', 'dias' => 5]);
    }

    public function test_erro_na_execucao_fica_registrado(): void
    {
        $regra = $this->fluxo(GatilhoWorkflow::ProcessoCriado, TipoAcaoWorkflow::CriarTarefa, [
            'descricao' => 'Tarefa',
            'responsaveis' => [999999],
        ]);
        $this->fluxos->desligar($regra, $this->administrador);
        $processo = Processo::factory()->create();
        $this->fluxos->religar($regra, $this->administrador);

        try {
            app(MotorWorkflow::class)->executar($regra->fresh(), GatilhoWorkflow::ProcessoCriado, ['processo_id' => $processo->id]);
            $this->fail('Execução com responsável inexistente não falhou.');
        } catch (QueryException) {
        }

        $execucao = WorkflowExecucao::query()->sole();
        $this->assertNotNull($execucao->erro);
        $this->assertNull($execucao->resultado);
        $this->assertSame(0, Tarefa::query()->count());
    }

    public function test_aviso_do_fluxo_chega_aos_perfis_escolhidos(): void
    {
        Notification::fake();
        $principal = User::factory()->create(['perfil' => Perfil::AdvogadoPrincipal]);
        $this->fluxo(GatilhoWorkflow::ProcessoCriado, TipoAcaoWorkflow::Notificar, [
            'perfis' => ['advogado_principal'],
            'titulo' => 'Processo novo',
            'mensagem' => 'Confira a equipe do processo.',
        ]);

        Processo::factory()->create();

        Notification::assertSentTo($principal, Aviso::class, fn (Aviso $aviso): bool => $aviso->tipo === 'fluxo' && $aviso->mensagem === 'Confira a equipe do processo.');
        Notification::assertNotSentTo($this->advogado, Aviso::class, fn (Aviso $aviso): bool => $aviso->tipo === 'fluxo');
    }
}

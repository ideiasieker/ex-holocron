<?php

namespace Tests\Feature;

use App\Enums\NivelAcesso;
use App\Enums\Perfil;
use App\Enums\PrioridadeTarefa;
use App\Enums\SituacaoTarefa;
use App\Enums\TipoProcesso;
use App\Models\Area;
use App\Models\Contato;
use App\Models\ListaTarefa;
use App\Models\Processo;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\FluxoJuridico;
use App\Services\Tarefas;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 3, bloco C1: lista, quadro, cadastro, ficha, ações e comentários das
 * tarefas (núcleo D-42 a D-54; D44).
 */
class TarefaTelasTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    private User $advogado;

    private User $estagiario;

    private Processo $processo;

    private ListaTarefa $lista;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(QualificacoesSeeder::class);
        $this->administrador = User::factory()->administrador()->semDoisFatores()->create();
        $this->advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $this->estagiario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Estagiario]);
        $this->processo = app(FluxoJuridico::class)->abrirProcesso(
            Contato::factory()->create(['nome' => 'Construtora Horizonte']),
            ['tipo' => TipoProcesso::Extrajudicial, 'area_id' => Area::factory()->create()->id],
        );
        $this->lista = ListaTarefa::query()->create(['nome' => 'Petições']);
    }

    private function tarefa(array $dados = [], ?array $responsaveis = null): Tarefa
    {
        return app(Tarefas::class)->criar([
            'descricao' => 'Redigir contestação',
            'data' => today()->addDays(3)->toDateString(),
            'lista_id' => $this->lista->id,
            'prioridade' => PrioridadeTarefa::Alta,
            ...$dados,
        ], $responsaveis ?? [$this->estagiario->id], $this->advogado);
    }

    public function test_cria_tarefa_com_vinculo_lista_nova_e_responsaveis(): void
    {
        $this->actingAs($this->advogado)->post(route('tarefas.store'), [
            'descricao' => 'Juntar procuração',
            'data' => today()->addDay()->toDateString(),
            'lista_nova' => 'Documentos do cliente',
            'prioridade' => 'urgente',
            'vinculo_tipo' => 'processo',
            'vinculo_processo' => $this->processo->id,
            'responsaveis' => [$this->estagiario->id, $this->advogado->id],
        ])->assertSessionHasNoErrors();

        $tarefa = Tarefa::query()->sole();
        $this->assertSame($this->processo->id, $tarefa->processo_id);
        $this->assertSame('Documentos do cliente', $tarefa->lista->nome);
        $this->assertSame(PrioridadeTarefa::Urgente, $tarefa->prioridade);
        $this->assertSame(SituacaoTarefa::Pendente, $tarefa->situacao);
        $this->assertCount(2, $tarefa->responsaveis);
    }

    public function test_tarefa_avulsa_e_campos_obrigatorios(): void
    {
        $this->actingAs($this->advogado)->post(route('tarefas.store'), [
            'descricao' => '',
            'data' => today()->subDay()->toDateString(),
            'prioridade' => 'alta',
            'vinculo_tipo' => 'processo',
            'responsaveis' => [],
        ])->assertSessionHasErrors(['descricao', 'data', 'lista_id', 'vinculo_id', 'responsaveis']);

        $this->actingAs($this->advogado)->post(route('tarefas.store'), [
            'descricao' => 'Ligar para o cartório',
            'data' => today()->toDateString(),
            'lista_id' => $this->lista->id,
            'prioridade' => 'baixa',
            'vinculo_tipo' => 'nenhum',
            'responsaveis' => [$this->advogado->id],
        ])->assertSessionHasNoErrors();

        $this->assertNull(Tarefa::query()->sole()->processo_id);
    }

    public function test_ciclo_feita_conferencia_e_proxima_tarefa(): void
    {
        $tarefa = $this->tarefa(['processo_id' => $this->processo->id]);

        // Quem não é responsável não marca como feita.
        $this->actingAs($this->advogado)->post(route('tarefas.feita', $tarefa))->assertSessionHasErrors('acao', null, 'acao');

        $this->actingAs($this->estagiario)->post(route('tarefas.feita', $tarefa))->assertSessionHasNoErrors();
        $this->assertSame(SituacaoTarefa::Feita, $tarefa->fresh()->situacao);
        $this->assertSame(1, $this->administrador->notifications()->where('data->tipo', 'tarefa_aguardando_conferencia')->count());

        // Concluir é do administrador ou do advogado principal.
        $this->actingAs($this->estagiario)->post(route('tarefas.concluir', $tarefa))->assertSessionHasErrors('acao', null, 'acao');
        $this->actingAs($this->administrador)->post(route('tarefas.concluir', $tarefa))->assertSessionHas('sugerir_proxima', true);
        $this->assertSame(SituacaoTarefa::Concluida, $tarefa->fresh()->situacao);

        // Próxima tarefa: mesmo vínculo, lista e responsáveis, ligada à anterior (núcleo D-46).
        $this->actingAs($this->administrador)->get(route('tarefas.create', ['anterior' => $tarefa->codigo_publico]))
            ->assertOk()->assertSee('Próxima tarefa depois de');

        $this->actingAs($this->administrador)->post(route('tarefas.store'), [
            'descricao' => 'Protocolar contestação',
            'data' => today()->addDays(5)->toDateString(),
            'lista_id' => $this->lista->id,
            'prioridade' => 'alta',
            'vinculo_tipo' => 'processo',
            'vinculo_processo' => $this->processo->id,
            'responsaveis' => [$this->estagiario->id],
            'tarefa_anterior_id' => $tarefa->id,
        ])->assertSessionHasNoErrors();

        $proxima = Tarefa::query()->whereKeyNot($tarefa->id)->sole();
        $this->assertTrue($proxima->tarefaAnterior->is($tarefa));
    }

    public function test_reabrir_e_cancelar_exigem_motivo_e_permissao(): void
    {
        $tarefa = $this->tarefa();
        app(Tarefas::class)->marcarFeita($tarefa, $this->estagiario);
        app(Tarefas::class)->concluir($tarefa->fresh(), $this->administrador);

        $this->actingAs($this->administrador)->post(route('tarefas.reabrir', $tarefa), ['motivo' => ''])->assertSessionHasErrors('motivo', null, 'acao');
        $this->actingAs($this->estagiario)->post(route('tarefas.reabrir', $tarefa), ['motivo' => 'Faltou anexo'])->assertSessionHasErrors('acao', null, 'acao');
        $this->actingAs($this->administrador)->post(route('tarefas.reabrir', $tarefa), ['motivo' => 'Faltou anexo'])->assertSessionHasNoErrors();
        $this->assertSame(SituacaoTarefa::Pendente, $tarefa->fresh()->situacao);

        // Cancela quem criou (o advogado), não o responsável.
        $this->actingAs($this->estagiario)->post(route('tarefas.cancelar', $tarefa), ['motivo' => 'Não precisa mais'])->assertSessionHasErrors('acao', null, 'acao');
        $this->actingAs($this->advogado)->post(route('tarefas.cancelar', $tarefa), ['motivo' => 'Não precisa mais'])->assertSessionHasNoErrors();
        $this->assertSame('Não precisa mais', $tarefa->fresh()->motivo_cancelamento);

        // Cancelada não é editada.
        $this->actingAs($this->advogado)->get(route('tarefas.edit', $tarefa))->assertRedirect(route('tarefas.show', $tarefa));
    }

    public function test_arrastar_no_quadro_volta_ao_quadro(): void
    {
        $tarefa = $this->tarefa();
        $quadro = '/tarefas?exibir=kanban&grupo=a_concluir';

        $this->actingAs($this->administrador)->get(route('tarefas.index', ['exibir' => 'kanban']))
            ->assertOk()->assertSee('quadroTarefas', false)->assertSee("soltar('feita')", false)->assertSee('Redigir contestação');

        // Soltar em "Feita" envia a ação de marcar como feita e volta ao quadro.
        $this->actingAs($this->estagiario)->post(route('tarefas.feita', $tarefa), ['voltar' => $quadro])
            ->assertRedirect(url($quadro));
        $this->assertSame(SituacaoTarefa::Feita, $tarefa->fresh()->situacao);

        // Movimento sem permissão: volta ao quadro com o erro.
        $this->actingAs($this->estagiario)->post(route('tarefas.concluir', $tarefa), ['voltar' => $quadro])
            ->assertRedirect(url($quadro))->assertSessionHasErrors('acao', null, 'acao');

        // Endereço de fora da lista de tarefas é ignorado.
        $this->actingAs($this->administrador)->post(route('tarefas.concluir', $tarefa), ['voltar' => 'https://exemplo.test/'])
            ->assertRedirect(route('tarefas.show', $tarefa));
    }

    public function test_comentarios_em_thread(): void
    {
        $tarefa = $this->tarefa();

        $this->actingAs($this->advogado)->post(route('tarefas.comentarios.store', $tarefa), ['texto' => 'Use o modelo novo.']);
        $comentario = $tarefa->comentarios()->sole();
        $this->actingAs($this->estagiario)->post(route('tarefas.comentarios.store', $tarefa), ['texto' => 'Combinado.', 'resposta_a_id' => $comentario->id]);

        $this->assertSame('Combinado.', $comentario->respostas()->sole()->texto);
        $this->actingAs($this->advogado)->get(route('tarefas.show', $tarefa))->assertOk()->assertSee('Use o modelo novo.')->assertSee('Combinado.');
    }

    public function test_mencao_no_comentario_avisa_o_usuario(): void
    {
        $tarefa = $this->tarefa();
        $this->estagiario->update(['name' => 'Bruna Lopes Teixeira']);
        User::factory()->semDoisFatores()->create(['name' => 'Bruno Carvalho', 'perfil' => Perfil::Advogado]);

        $this->actingAs($this->advogado)->post(route('tarefas.comentarios.store', $tarefa), ['texto' => "@Bruna Lopes Teixeira pode revisar?\n@{$this->advogado->name} anotado"]);

        $comentario = $tarefa->comentarios()->sole();
        $this->assertEqualsCanonicalizing([$this->estagiario->id, $this->advogado->id], $comentario->mencionados);

        // Só a mencionada é avisada (o autor não), com link para o comentário.
        $aviso = $this->estagiario->notifications()->where('data->tipo', 'mencao')->sole();
        $this->assertSame('mencao', $aviso->data['tipo']);
        $this->assertStringContainsString('#comentario-'.$comentario->id, $aviso->data['url']);
        $this->assertSame(0, $this->advogado->notifications()->count());

        $this->actingAs($this->estagiario)->get(route('tarefas.show', $tarefa))->assertOk()
            ->assertSee('<span class="rounded-pill bg-acento-suave px-1 font-medium text-acento-forte">@Bruna Lopes Teixeira</span>', false)
            ->assertSee('Bruno Carvalho');
    }

    public function test_lista_filtros_quadro_e_restricao(): void
    {
        $minha = $this->tarefa(['descricao' => 'Revisar cálculo']);
        $concluida = $this->tarefa(['descricao' => 'Tarefa antiga']);
        app(Tarefas::class)->marcarFeita($concluida, $this->estagiario);
        app(Tarefas::class)->concluir($concluida->fresh(), $this->administrador);

        $privado = app(FluxoJuridico::class)->abrirProcesso(
            Contato::factory()->create(),
            ['tipo' => TipoProcesso::Extrajudicial, 'area_id' => $this->processo->area_id, 'nivel_acesso' => NivelAcesso::Privado],
            [$this->administrador->id => ['papel' => null]],
        );
        $restrita = $this->tarefa(['descricao' => 'Tarefa sigilosa', 'processo_id' => $privado->id], [$this->administrador->id]);

        $this->actingAs($this->advogado)->get(route('tarefas.index'))
            ->assertOk()->assertSee('Revisar cálculo')->assertDontSee('Tarefa antiga')->assertDontSee('Tarefa sigilosa');
        $this->actingAs($this->advogado)->get(route('tarefas.index', ['grupo' => 'concluidas']))->assertSee('Tarefa antiga')->assertDontSee('Revisar cálculo');
        $this->actingAs($this->advogado)->get(route('tarefas.index', ['exibir' => 'kanban']))->assertOk()->assertSee('Feita, aguardando conferência');
        $this->actingAs($this->estagiario)->get(route('tarefas.index', ['responsavel' => [(string) $this->estagiario->id], 'q' => 'calculo']))->assertSee('Revisar cálculo');
        $this->actingAs($this->advogado)->get(route('tarefas.show', $restrita))->assertForbidden();
        $this->actingAs($this->administrador)->get(route('tarefas.index'))->assertSee('Tarefa sigilosa');
        $this->actingAs($this->advogado)->get(route('tarefas.show', $minha))->assertOk();
    }

    public function test_exclusao_so_com_permissao_e_motivo(): void
    {
        $tarefa = $this->tarefa();

        $this->actingAs($this->advogado)->delete(route('tarefas.destroy', $tarefa), ['motivo' => 'Duplicada'])->assertForbidden();
        $this->actingAs($this->administrador)->delete(route('tarefas.destroy', $tarefa), ['motivo' => 'Duplicada'])->assertRedirect(route('tarefas.index'));
        $this->assertSoftDeleted($tarefa);
    }

    public function test_barra_de_busca_mostra_status_quem_criou_responsavel_e_busca_nessa_ordem(): void
    {
        $html = $this->actingAs($this->advogado)->get(route('tarefas.index'))->assertOk()->getContent();

        $posicoes = [
            strpos($html, '>Status:'),
            strpos($html, '>Quem criou:'),
            strpos($html, '>Responsável:'),
            strpos($html, 'id="q"'),
        ];

        $this->assertNotFalse(min($posicoes));
        $this->assertSame($posicoes, collect($posicoes)->sort()->values()->all());
    }

    public function test_responsavel_aceita_mais_de_um_usuario_ao_mesmo_tempo(): void
    {
        $outro = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado, 'name' => 'Outra Pessoa Teste']);
        $this->tarefa(['descricao' => 'Tarefa do estagiário'], [$this->estagiario->id]);
        $this->tarefa(['descricao' => 'Tarefa de outra pessoa'], [$outro->id]);
        $this->tarefa(['descricao' => 'Tarefa de terceiro'], [$this->advogado->id]);

        $this->actingAs($this->advogado)->get(route('tarefas.index', ['responsavel' => [$this->estagiario->id, $outro->id]]))
            ->assertOk()
            ->assertSee('Tarefa do estagiário')
            ->assertSee('Tarefa de outra pessoa')
            ->assertDontSee('Tarefa de terceiro');
    }

    public function test_tarefas_por_periodo(): void
    {
        $this->tarefa(['descricao' => 'Daqui a três dias']);
        $this->tarefa(['descricao' => 'No ano que vem', 'data' => today()->addYear()->toDateString()]);

        $this->actingAs($this->advogado)->get(route('tarefas.index', ['modo' => 'semana', 'data' => today()->addDays(3)->toDateString()]))
            ->assertOk()->assertSee('Daqui a três dias')->assertDontSee('No ano que vem');
        $this->actingAs($this->advogado)->get(route('tarefas.index', ['modo' => 'lista', 'de' => today()->toDateString(), 'ate' => today()->addDays(10)->toDateString()]))
            ->assertSee('Daqui a três dias')->assertDontSee('No ano que vem');
        $this->actingAs($this->advogado)->get(route('tarefas.index', ['modo' => 'ano', 'data' => today()->addYear()->toDateString()]))
            ->assertSee('No ano que vem')->assertDontSee('Daqui a três dias');
        // Lista padrão: do 1º dia ao último dia do ano vigente.
        $this->actingAs($this->advogado)->get(route('tarefas.index'))->assertSee('Daqui a três dias')->assertDontSee('No ano que vem');
        $this->actingAs($this->advogado)->get(route('tarefas.index', ['modo' => 'todas']))->assertSee('Daqui a três dias')->assertSee('No ano que vem');
    }
}

<?php

namespace Tests\Feature;

use App\Enums\NivelAcesso;
use App\Enums\Perfil;
use App\Enums\SituacaoAudiencia;
use App\Enums\SituacaoPrazo;
use App\Enums\SituacaoSolicitacao;
use App\Enums\TipoEtiqueta;
use App\Enums\TipoProcesso;
use App\Models\Area;
use App\Models\Audiencia;
use App\Models\Contato;
use App\Models\EstadoPrazo;
use App\Models\Etiqueta;
use App\Models\Prazo;
use App\Models\Processo;
use App\Models\SolicitacaoRemarcacao;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\FluxoJuridico;
use App\Services\Prazos;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Fase 3, bloco C2: prazos com histórico e remarcação, audiências com
 * resultado e recorrência (D08; núcleo D-16, D-27, D-35, D-84 a D-87a).
 */
class PrazoAudienciaTelasTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    private User $advogado;

    private Processo $processo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(QualificacoesSeeder::class);
        $this->administrador = User::factory()->administrador()->semDoisFatores()->create();
        $this->advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $this->processo = app(FluxoJuridico::class)->abrirProcesso(
            Contato::factory()->create(['nome' => 'Padaria Estrela']),
            ['tipo' => TipoProcesso::Extrajudicial, 'area_id' => Area::factory()->create()->id],
            [$this->advogado->id => ['papel' => null]],
        );
    }

    private function prazo(array $dados = []): Prazo
    {
        return app(Prazos::class)->criar([
            'processo_id' => $this->processo->id,
            'descricao' => 'Contestação',
            'tipo' => 'legal',
            'data_inicio' => '2026-11-05',
            'dias' => 15,
            'tipo_contagem' => 'dias_uteis',
            'data_fim' => '2026-11-26',
            'responsavel_id' => $this->advogado->id,
            ...$dados,
        ], $this->advogado);
    }

    public function test_cadastra_prazo_manual_com_fim_calculado(): void
    {
        $this->actingAs($this->advogado)->post(route('prazos.store'), [
            'processo_id' => $this->processo->id,
            'descricao' => 'Réplica',
            'tipo' => 'legal',
            'data_inicio' => '2026-11-05',
            'dias' => 5,
            'tipo_contagem' => 'dias_uteis',
            'responsaveis' => [$this->advogado->id],
        ])->assertSessionHasNoErrors();

        $prazo = Prazo::query()->sole();
        $this->assertSame('2026-11-12', $prazo->data_fim->toDateString());
        $this->assertTrue($prazo->estaEm(SituacaoPrazo::Aberto));
        $this->assertSame(1, $prazo->historico()->count());
    }

    public function test_prazo_cadastrado_grava_as_etiquetas_escolhidas(): void
    {
        $etiqueta = Etiqueta::query()->create(['nome' => 'Urgente', 'cor' => '#8A8444', 'tipo' => TipoEtiqueta::Geral, 'mostrar_em' => null, 'ativo' => true]);

        $this->actingAs($this->advogado)->post(route('prazos.store'), [
            'processo_id' => $this->processo->id,
            'descricao' => 'Contestação',
            'tipo' => 'legal',
            'data_inicio' => '2026-11-05',
            'dias' => 5,
            'tipo_contagem' => 'dias_uteis',
            'responsaveis' => [$this->advogado->id],
            'etiquetas' => [$etiqueta->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame([$etiqueta->id], Prazo::query()->sole()->etiquetas()->pluck('etiquetas.id')->all());
    }

    public function test_quem_nao_decide_pede_e_quem_decide_aprova_nova_versao(): void
    {
        $prazo = $this->prazo();

        $this->actingAs($this->advogado)->post(route('prazos.remarcar', $prazo), [
            'data_inicio' => '2026-11-05', 'dias' => 20, 'tipo_contagem' => 'dias_uteis', 'data_fim' => '2026-12-03',
            'responsaveis' => [$this->advogado->id], 'motivo' => 'Suspensão do expediente',
        ])->assertSessionHasNoErrors();

        // O prazo não muda até a decisão; o administrador é avisado.
        $this->assertSame('2026-11-26', $prazo->fresh()->data_fim->toDateString());
        $solicitacao = SolicitacaoRemarcacao::query()->sole();
        $this->assertSame(1, $this->administrador->notifications()->where('data->tipo', 'remarcacao_pedida')->count());

        $this->actingAs($this->advogado)->post(route('remarcacoes.decidir', $solicitacao), ['decisao' => 'aprovar'])->assertForbidden();
        $this->actingAs($this->administrador)->post(route('remarcacoes.decidir', $solicitacao), ['decisao' => 'aprovar'])->assertRedirect(route('prazos.show', $prazo));

        $prazo->refresh();
        $this->assertSame('2026-12-03', $prazo->data_fim->toDateString());
        $this->assertSame(2, $prazo->versao);
        $this->assertSame(2, $prazo->historico()->count());
        $this->assertSame(SituacaoSolicitacao::Aprovada, $solicitacao->fresh()->situacao);
    }

    public function test_administrador_remarca_direto_e_muda_estado(): void
    {
        $prazo = $this->prazo();

        $this->actingAs($this->administrador)->post(route('prazos.remarcar', $prazo), [
            'data_inicio' => '2026-11-05', 'dias' => 10, 'tipo_contagem' => 'dias_corridos',
            'responsaveis' => [$this->administrador->id], 'motivo' => 'Prazo em dobro não se aplica',
        ])->assertSessionHasNoErrors();

        $prazo->refresh();
        $this->assertSame('2026-11-15', $prazo->data_fim->toDateString());
        $this->assertSame($this->administrador->id, $prazo->responsavel_id);
        $this->assertSame(2, $prazo->versao);

        $cumprido = EstadoPrazo::doSistema(SituacaoPrazo::Cumprido);
        $this->actingAs($this->advogado)->patch(route('prazos.estado', $prazo), ['estado_id' => $cumprido->id])->assertRedirect();
        $this->assertTrue($prazo->fresh()->estaEm(SituacaoPrazo::Cumprido));
    }

    public function test_aviso_no_dia_util_anterior_ao_fim_uma_vez(): void
    {
        // Sexta, 06/11/2026: dois dias úteis à frente vão até terça, 10/11 (D55).
        Carbon::setTestNow('2026-11-06 07:00:00');
        $prazo = $this->prazo(['data_fim' => '2026-11-09']);
        $this->prazo(['descricao' => 'Terça', 'data_fim' => '2026-11-10']);
        $this->prazo(['descricao' => 'Quinta', 'data_fim' => '2026-11-12']);

        $this->assertSame(2, app(Prazos::class)->avisarVencimentos());
        $this->assertSame(0, app(Prazos::class)->avisarVencimentos());
        $this->assertTrue($this->advogado->notifications()->where('data->tipo', Prazos::AVISO_VENCIMENTO)->where('data->prazo_id', $prazo->id)->exists());

        Carbon::setTestNow();
    }

    public function test_audiencia_recorrente_resultado_e_redesignacao(): void
    {
        $this->actingAs($this->advogado)->post(route('audiencias.store'), [
            'vinculo_tipo' => 'processo',
            'vinculo_processo' => $this->processo->id,
            'tipo' => 'instrucao',
            'data_hora' => now()->addDays(10)->setTime(14, 0)->format('Y-m-d\TH:i'),
            'modalidade' => 'remota',
            'link' => 'https://sala.exemplo.test/123',
            'responsaveis' => [$this->advogado->id],
            'ocorrencias' => 3,
            'intervalo_dias' => 7,
        ])->assertSessionHasNoErrors()->assertSessionHas('sugerir_tarefa', true);

        $serie = Audiencia::query()->orderBy('data_hora')->get();
        $this->assertCount(3, $serie);
        $this->assertSame(1, $serie->pluck('serie')->unique()->count());
        $this->assertSame(7, (int) $serie[0]->data_hora->diffInDays($serie[1]->data_hora));

        // Sugestões de tarefa pelo tipo (instrução) e criação das marcadas.
        $this->actingAs($this->advogado)->get(route('audiencias.show', $serie[0]))->assertOk()->assertSee('Intimar as testemunhas');
        $this->actingAs($this->advogado)->post(route('audiencias.tarefas', $serie[0]), ['sugestoes' => ['roteiro' => ['criar' => 1], 'confirmar' => ['criar' => 0]]])->assertSessionHasNoErrors();
        $this->assertSame(1, Tarefa::query()->where('processo_id', $this->processo->id)->count());

        // Realizada sem anotações; adiada exige o motivo.
        $this->actingAs($this->advogado)->post(route('audiencias.resultado', $serie[2]), ['situacao' => 'adiada'])->assertSessionHasErrors('resultado', null, 'resultado');
        $this->actingAs($this->advogado)->post(route('audiencias.resultado', $serie[0]), ['situacao' => 'realizada'])->assertSessionHasNoErrors();
        $this->assertSame(SituacaoAudiencia::Realizada, $serie[0]->fresh()->situacao);

        // Redesignar: o administrador remarca direto; nasce outra ligada à anterior.
        $this->actingAs($this->administrador)->post(route('audiencias.remarcar', $serie[1]), [
            'data_hora' => now()->addDays(40)->setTime(10, 0)->format('Y-m-d\TH:i'),
            'modalidade' => 'presencial',
            'local' => 'Sala 5',
            'motivo' => 'Pedido do juízo',
        ])->assertSessionHasNoErrors();

        $this->assertSame(SituacaoAudiencia::Redesignada, $serie[1]->fresh()->situacao);
        $nova = Audiencia::query()->where('audiencia_anterior_id', $serie[1]->id)->sole();
        $this->assertSame('Sala 5', $nova->local);
        $this->assertTrue($nova->responsaveis->first()->is($this->advogado));
    }

    public function test_pagina_indicadores_e_restricao(): void
    {
        $this->prazo(['descricao' => 'Prazo de hoje', 'data_fim' => today()->toDateString()]);
        $privado = app(FluxoJuridico::class)->abrirProcesso(
            Contato::factory()->create(),
            ['tipo' => TipoProcesso::Extrajudicial, 'area_id' => $this->processo->area_id, 'nivel_acesso' => NivelAcesso::Privado],
            [$this->administrador->id => ['papel' => null]],
        );
        $restrito = $this->prazo(['descricao' => 'Prazo sigiloso', 'processo_id' => $privado->id, 'responsavel_id' => $this->administrador->id]);

        $resposta = $this->actingAs($this->advogado)->get(route('prazos-audiencias.index'));
        $resposta->assertOk()->assertSee('Prazo de hoje')->assertSee('Vence hoje')->assertDontSee('Prazo sigiloso');
        $this->assertSame(1, $resposta->viewData('indicadores')['Prazos que vencem hoje']);

        $this->actingAs($this->advogado)->get(route('prazos.show', $restrito))->assertForbidden();
        $this->actingAs($this->advogado)->get(route('prazos-audiencias.index', ['aba' => 'audiencias']))->assertOk();
        $this->actingAs($this->advogado)->get(route('prazos-audiencias.index', ['aba' => 'remarcacoes']))->assertOk();
        $this->actingAs($this->advogado)->get(route('audiencias.create', ['processo' => $this->processo->codigo_publico]))->assertOk();
        $this->actingAs($this->advogado)->get(route('prazos.create'))->assertOk();
    }
}

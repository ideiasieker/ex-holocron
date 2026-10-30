<?php

namespace Tests\Feature;

use App\Enums\AcaoAuditoria;
use App\Enums\EscopoRegraRateio;
use App\Enums\Perfil;
use App\Enums\PrioridadeTarefa;
use App\Enums\SituacaoLancamento;
use App\Enums\SituacaoRateio;
use App\Enums\TipoBeneficiario;
use App\Enums\TipoContagem;
use App\Enums\TipoLancamento;
use App\Enums\TipoPrazo;
use App\Exceptions\RateioInvalidoException;
use App\Models\Area;
use App\Models\BloqueioHonorario;
use App\Models\Contato;
use App\Models\Lancamento;
use App\Models\LancamentoRateio;
use App\Models\ListaTarefa;
use App\Models\LogAuditoria;
use App\Models\Processo;
use App\Models\RegraRateio;
use App\Models\User;
use App\Models\ValorRetido;
use App\Notifications\Aviso;
use App\Services\BloqueiosHonorario;
use App\Services\Financeiro;
use App\Services\Prazos;
use App\Services\RegrasRateio;
use App\Services\Tarefas;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use LogicException;
use Tests\TestCase;

class FinanceiroTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    private User $socio50;

    private User $socio30;

    private Contato $indicador;

    private Financeiro $financeiro;

    protected function setUp(): void
    {
        parent::setUp();

        $this->administrador = User::factory()->administrador()->create();
        $this->socio50 = User::factory()->create(['perfil' => Perfil::AdvogadoPrincipal]);
        $this->socio30 = User::factory()->create(['perfil' => Perfil::Advogado]);
        $this->indicador = Contato::factory()->create();
        $this->financeiro = app(Financeiro::class);
    }

    /**
     * Regra 50/30/20: dois sócios e quem indicou o cliente (D11).
     */
    private function regra502030(): RegraRateio
    {
        return app(RegrasRateio::class)->criar(
            ['nome' => 'Padrão 50/30/20', 'escopo' => EscopoRegraRateio::Global, 'vigencia_inicio' => '2026-01-01'],
            [
                ['beneficiario_tipo' => TipoBeneficiario::Usuario, 'beneficiario_id' => $this->socio50->id, 'percentual' => 50, 'papel' => 'socio_50'],
                ['beneficiario_tipo' => TipoBeneficiario::Usuario, 'beneficiario_id' => $this->socio30->id, 'percentual' => 30, 'papel' => 'socio_30'],
                ['beneficiario_tipo' => TipoBeneficiario::Contato, 'beneficiario_id' => $this->indicador->id, 'percentual' => 20],
            ],
            $this->administrador,
        );
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function honorario(float $valor, array $dados = []): Lancamento
    {
        return $this->financeiro->lancar([
            'tipo' => TipoLancamento::Receita,
            'honorario' => true,
            'descricao' => 'Honorários iniciais',
            'valor' => $valor,
            'data_competencia' => today()->toDateString(),
            ...$dados,
        ], $this->administrador);
    }

    public function test_regra_precisa_somar_100(): void
    {
        $regras = app(RegrasRateio::class);
        $base = ['nome' => 'Regra', 'escopo' => EscopoRegraRateio::Global, 'vigencia_inicio' => '2026-01-01'];

        try {
            $regras->criar($base, [
                ['beneficiario_tipo' => 'usuario', 'beneficiario_id' => $this->socio50->id, 'percentual' => 50],
                ['beneficiario_tipo' => 'usuario', 'beneficiario_id' => $this->socio30->id, 'percentual' => 49.99],
            ], $this->administrador);
            $this->fail('Regra com 99,99% aceita.');
        } catch (RateioInvalidoException $erro) {
            $this->assertStringContainsString('99,99%', $erro->getMessage());
        }

        try {
            $regras->criar($base, [
                ['beneficiario_tipo' => 'usuario', 'beneficiario_id' => $this->socio50->id, 'percentual' => 50],
                ['beneficiario_tipo' => 'usuario', 'beneficiario_id' => $this->socio50->id, 'percentual' => 50],
            ], $this->administrador);
            $this->fail('Beneficiário repetido aceito.');
        } catch (RateioInvalidoException) {
        }

        try {
            $regras->criar([...$base, 'escopo' => EscopoRegraRateio::Area], [
                ['beneficiario_tipo' => 'usuario', 'beneficiario_id' => $this->socio50->id, 'percentual' => 100],
            ], $this->administrador);
            $this->fail('Regra por área sem área aceita.');
        } catch (RateioInvalidoException) {
        }

        $this->assertSame(0, RegraRateio::query()->count());

        $criminal = $regras->criar([...$base, 'escopo' => EscopoRegraRateio::Area, 'area_id' => Area::factory()->create()->id], [
            ['beneficiario_tipo' => 'usuario', 'beneficiario_id' => $this->socio50->id, 'percentual' => 100],
        ], $this->administrador);
        $this->assertSame('100.00', $criminal->itens()->sum('percentual') == 100 ? '100.00' : 'erro');
    }

    public function test_centavo_vai_para_a_menor_porcentagem_mesmo_fora_da_ordem(): void
    {
        // Menor porcentagem cadastrada no meio da regra, e um centavo não divisível.
        $regra = app(RegrasRateio::class)->criar(
            ['nome' => 'Regra 45/10/45', 'escopo' => EscopoRegraRateio::Global, 'vigencia_inicio' => '2026-01-01'],
            [
                ['beneficiario_tipo' => 'usuario', 'beneficiario_id' => $this->socio50->id, 'percentual' => 45],
                ['beneficiario_tipo' => 'usuario', 'beneficiario_id' => $this->socio30->id, 'percentual' => 10],
                ['beneficiario_tipo' => 'contato', 'beneficiario_id' => $this->indicador->id, 'percentual' => 45],
            ],
            $this->administrador,
        );

        $lancamento = $this->honorario(100.03, ['processo_id' => Processo::factory()->create(['regra_rateio_id' => $regra->id])->id]);

        $this->assertSame(['45.01', '10.01', '45.01'], $lancamento->rateio()->orderBy('id')->pluck('valor_aplicado')->all());
        $this->assertSame('100.03', number_format((float) $lancamento->rateio()->sum('valor_aplicado'), 2, '.', ''));
    }

    public function test_so_administrador_e_advogado_principal_criam_regras(): void
    {
        $this->expectException(AuthorizationException::class);

        app(RegrasRateio::class)->criar(
            ['nome' => 'Regra', 'escopo' => EscopoRegraRateio::Global, 'vigencia_inicio' => '2026-01-01'],
            [['beneficiario_tipo' => 'usuario', 'beneficiario_id' => $this->socio30->id, 'percentual' => 100]],
            $this->socio30,
        );
    }

    public function test_honorario_e_dividido_e_congelado_com_centavos_corretos(): void
    {
        $regra = $this->regra502030();
        $processo = Processo::factory()->create(['regra_rateio_id' => $regra->id]);

        $lancamento = $this->honorario(1000.01, ['processo_id' => $processo->id]);

        $this->assertSame($regra->id, $lancamento->regra_rateio_id);
        // O centavo que sobra vai para a menor porcentagem: quem indicou, com 20% (D52).
        $this->assertSame(['500.00', '300.00', '200.01'], $lancamento->rateio()->orderBy('id')->pluck('valor_aplicado')->all());
        $this->assertSame('1000.01', number_format((float) $lancamento->rateio()->sum('valor_aplicado'), 2, '.', ''));

        // Mudar a regra não altera o que já foi congelado (D07).
        app(RegrasRateio::class)->substituirItens($regra, [
            ['beneficiario_tipo' => 'usuario', 'beneficiario_id' => $this->socio50->id, 'percentual' => 100],
        ], $this->administrador);

        $this->assertSame(3, $lancamento->rateio()->count());

        $this->expectException(LogicException::class);

        $lancamento->rateio()->first()->update(['valor_aplicado' => 1]);
    }

    public function test_sem_regra_o_pagamento_fica_bloqueado_ate_o_administrador_escolher(): void
    {
        Notification::fake();
        $processo = Processo::factory()->create();

        Notification::assertSentTo($this->administrador, Aviso::class, fn (Aviso $aviso): bool => $aviso->tipo === 'regra_rateio_pendente');

        $lancamento = $this->honorario(600, ['processo_id' => $processo->id]);
        $this->assertSame(0, $lancamento->rateio()->count());

        try {
            $this->financeiro->registrarPagamento($lancamento, $this->administrador);
            $this->fail('Honorário sem regra foi pago.');
        } catch (LogicException $erro) {
            $this->assertStringContainsString('D19', $erro->getMessage());
        }

        try {
            $this->financeiro->selecionarRegra($processo, $this->regra502030(), $this->socio30);
            $this->fail('Advogado escolheu a regra.');
        } catch (AuthorizationException) {
        }

        $this->financeiro->selecionarRegra($processo, RegraRateio::query()->sole(), $this->administrador);

        $lancamento->refresh();
        $this->assertSame(3, $lancamento->rateio()->count());

        $this->financeiro->registrarPagamento($lancamento, $this->administrador);
        $this->assertSame(SituacaoLancamento::Pago, $lancamento->fresh()->situacao);
    }

    public function test_lancamento_de_quem_nao_e_administrador_avisa_e_pagamento_informado_aguarda_aprovacao(): void
    {
        Notification::fake();
        $atendente = User::factory()->create(['perfil' => Perfil::Atendimento]);

        $lancamento = $this->financeiro->lancar([
            'tipo' => TipoLancamento::Receita, 'descricao' => 'Consulta', 'valor' => 300, 'data_competencia' => today()->toDateString(),
        ], $atendente);

        Notification::assertSentTo($this->administrador, Aviso::class, fn (Aviso $aviso): bool => $aviso->tipo === 'lancamento_por_usuario');

        $this->financeiro->informarPagamento($lancamento, $atendente);
        $this->assertSame(SituacaoLancamento::PagamentoInformado, $lancamento->fresh()->situacao);
        Notification::assertSentTo($this->administrador, Aviso::class, fn (Aviso $aviso): bool => $aviso->tipo === 'pagamento_informado');

        try {
            $this->financeiro->registrarPagamento($lancamento, $atendente);
            $this->fail('Atendimento deu baixa no pagamento.');
        } catch (AuthorizationException) {
        }

        $this->financeiro->registrarPagamento($lancamento, $this->administrador);
        $this->assertSame($this->administrador->id, $lancamento->fresh()->pagamento_aprovado_por);
    }

    public function test_mesma_chave_de_idempotencia_nao_duplica_o_lancamento(): void
    {
        $dados = ['tipo' => TipoLancamento::Receita, 'descricao' => 'Pix', 'valor' => 150, 'data_competencia' => today()->toDateString(), 'idempotency_key' => 'mp-123'];

        $primeiro = $this->financeiro->lancar($dados, $this->administrador);
        $reenvio = $this->financeiro->lancar($dados, $this->administrador);

        $this->assertTrue($primeiro->is($reenvio));
        $this->assertSame(1, Lancamento::query()->count());

        $this->expectException(QueryException::class);

        Lancamento::factory()->create(['idempotency_key' => 'mp-123']);
    }

    public function test_honorario_parcelado_gera_parcelas_mensais(): void
    {
        $parcelas = $this->financeiro->lancarParcelas(
            ['tipo' => TipoLancamento::Receita, 'honorario' => false, 'descricao' => 'Honorários', 'data_competencia' => '2026-11-01'],
            [5000, 1000, 1000, 1000, 1000, 1000],
            now()->setDate(2026, 11, 10),
            $this->administrador,
        );

        $this->assertCount(6, $parcelas);
        $this->assertSame(10000.0, $parcelas->sum(fn (Lancamento $parcela): float => (float) $parcela->valor));
        $this->assertSame(['2026-11-10', '2026-12-10', '2027-01-10'], $parcelas->take(3)->map(fn (Lancamento $parcela): string => $parcela->data_vencimento->toDateString())->all());
        $this->assertSame([1, 6], [$parcelas->first()->parcela, $parcelas->last()->total_parcelas]);
        $this->assertSame(1, $parcelas->pluck('grupo_parcelamento')->unique()->count());
    }

    public function test_atraso_bloqueia_honorarios_retem_e_liberacao_paga(): void
    {
        Notification::fake();
        $regra = $this->regra502030();
        $processo = Processo::factory()->create(['regra_rateio_id' => $regra->id]);
        $outroProcesso = Processo::factory()->create(['regra_rateio_id' => $regra->id]);
        $bloqueios = app(BloqueiosHonorario::class);

        // Honorário lançado antes do atraso, ainda não pago: também fica retido (D46).
        $anterior = $this->honorario(500, ['processo_id' => $processo->id]);

        app(Tarefas::class)->criar([
            'descricao' => 'Juntar procuração',
            'data' => today()->subDays(2),
            'lista_id' => ListaTarefa::query()->create(['nome' => 'Geral'])->id,
            'prioridade' => PrioridadeTarefa::Media,
            'processo_id' => $processo->id,
        ], [$this->socio30->id], $this->administrador);

        $this->assertSame(1, $bloqueios->verificarAtrasos());
        $this->assertSame(0, $bloqueios->verificarAtrasos());
        $this->assertTrue($bloqueios->estaBloqueado($this->socio30));
        $this->assertFalse($bloqueios->estaBloqueado($this->socio50));
        Notification::assertSentTo($this->administrador, Aviso::class, fn (Aviso $aviso): bool => $aviso->tipo === 'honorarios_bloqueados');
        Notification::assertSentTo($this->socio30, Aviso::class, fn (Aviso $aviso): bool => $aviso->tipo === 'honorarios_retidos' && str_contains($aviso->mensagem, $processo->numeroCnjFormatado()));

        $parteAnterior = $anterior->rateio()->where('beneficiario_tipo', 'usuario')->where('beneficiario_id', $this->socio30->id)->sole();
        $this->assertSame(SituacaoRateio::Retido, $parteAnterior->situacao);

        $lancamento = $this->honorario(1000, ['processo_id' => $processo->id]);
        $linhas = $lancamento->rateio()->orderBy('id')->get();

        $this->assertSame([SituacaoRateio::Previsto, SituacaoRateio::Retido, SituacaoRateio::Previsto], $linhas->pluck('situacao')->all());
        $retido = ValorRetido::query()->where('lancamento_rateio_id', $linhas[1]->id)->sole();
        $this->assertSame('300.00', $retido->valor);
        $this->assertSame([$processo->id], $retido->processos_ids);

        // Processo sem atraso: os honorários do mesmo sócio seguem normais.
        $semAtraso = $this->honorario(1000, ['processo_id' => $outroProcesso->id]);
        $parteSemAtraso = $semAtraso->rateio()->where('beneficiario_tipo', 'usuario')->where('beneficiario_id', $this->socio30->id)->sole();
        $this->assertSame(SituacaoRateio::Previsto, $parteSemAtraso->situacao);
        $this->financeiro->registrarPagamento($semAtraso, $this->administrador);
        $this->financeiro->pagarHonorario($parteSemAtraso, $this->administrador);
        $this->assertSame(SituacaoRateio::Pago, $parteSemAtraso->fresh()->situacao);

        $painel = $this->financeiro->painelHonorarios()->keyBy(fn (array $linha): int => $linha['usuario']->id);
        $this->assertTrue($painel[$this->socio30->id]['bloqueado']);
        $this->assertSame('450.00', $painel[$this->socio30->id]['retido']);
        $this->assertSame('1250.00', $painel[$this->socio50->id]['previsto']);

        $bloqueio = BloqueioHonorario::query()->sole();

        try {
            $bloqueios->liberar($bloqueio, $this->socio30);
            $this->fail('Advogado liberou bloqueio.');
        } catch (AuthorizationException) {
        }

        $bloqueios->liberar($bloqueio, $this->administrador, 'Tarefa cumprida.');

        $this->assertFalse($bloqueios->estaBloqueado($this->socio30));
        $this->assertSame(SituacaoRateio::Liberado, $linhas[1]->fresh()->situacao);
        $this->assertSame(SituacaoRateio::Liberado, $parteAnterior->fresh()->situacao);
        $this->assertNotNull($retido->fresh()->liberado_em);
        Notification::assertSentTo($this->administrador, Aviso::class, fn (Aviso $aviso): bool => $aviso->tipo === 'honorarios_liberados' && $aviso->dados['valor'] === 450.0);
        $this->assertTrue(LogAuditoria::query()->where('acao', AcaoAuditoria::LiberarBloqueio)->where('entidade_id', $bloqueio->id)->exists());

        $this->financeiro->registrarPagamento($lancamento, $this->administrador);
        $this->financeiro->pagarHonorario($linhas[1]->fresh(), $this->administrador);
        $this->assertSame(SituacaoRateio::Pago, $linhas[1]->fresh()->situacao);
        $this->assertNotNull($retido->fresh()->pago_em);
    }

    public function test_advogado_principal_e_financeiro_operam_o_financeiro(): void
    {
        $financeiro = User::factory()->create(['perfil' => Perfil::Financeiro]);
        $regra = $this->regra502030();
        $processo = Processo::factory()->create();

        $this->financeiro->selecionarRegra($processo, $regra, $financeiro);
        $lancamento = $this->honorario(900, ['processo_id' => $processo->id]);
        $this->financeiro->registrarPagamento($lancamento, $financeiro);
        $this->financeiro->pagarHonorario($lancamento->rateio()->orderBy('id')->first(), $this->socio50);

        $this->assertSame(SituacaoLancamento::Pago, $lancamento->fresh()->situacao);
        $this->assertTrue(Gate::forUser($financeiro)->allows('ver-registro', $lancamento->rateio()->first()));
        $this->assertTrue(Gate::forUser($financeiro)->allows('gerir-regras-rateio'));
        $this->assertFalse(Gate::forUser($this->socio30)->allows('administrar-financeiro'));
    }

    public function test_prazo_atrasado_tambem_bloqueia(): void
    {
        app(Prazos::class)->criar([
            'processo_id' => Processo::factory()->create()->id,
            'descricao' => 'Recurso',
            'tipo' => TipoPrazo::Legal,
            'data_inicio' => today()->subDays(20)->toDateString(),
            'dias' => 15,
            'tipo_contagem' => TipoContagem::DiasUteis,
            'data_fim' => today()->subDay()->toDateString(),
            'responsavel_id' => $this->socio30->id,
        ], $this->administrador);

        $this->artisan('honorarios:verificar-atrasos')->expectsOutput('Bloqueios novos: 1.')->assertSuccessful();

        $this->assertTrue(app(BloqueiosHonorario::class)->estaBloqueado($this->socio30));
    }

    public function test_cada_beneficiario_ve_so_a_propria_linha_do_rateio(): void
    {
        $lancamento = $this->honorario(1000, ['processo_id' => Processo::factory()->create(['regra_rateio_id' => $this->regra502030()->id])->id]);
        $linhaSocio30 = $lancamento->rateio()->where('beneficiario_id', $this->socio30->id)->where('beneficiario_tipo', 'usuario')->sole();
        $linhaSocio50 = $lancamento->rateio()->where('beneficiario_id', $this->socio50->id)->where('beneficiario_tipo', 'usuario')->sole();

        $this->assertTrue(Gate::forUser($this->socio30)->allows('ver-registro', $linhaSocio30));
        $this->assertFalse(Gate::forUser($this->socio30)->allows('ver-registro', $linhaSocio50));
        $this->assertTrue(Gate::forUser($this->administrador)->allows('ver-registro', $linhaSocio30));
        $this->assertTrue(Gate::forUser($this->socio50)->allows('ver-registro', $linhaSocio30));
        $this->assertInstanceOf(LancamentoRateio::class, $linhaSocio30);
    }
}

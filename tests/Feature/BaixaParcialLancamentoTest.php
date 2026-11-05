<?php

namespace Tests\Feature;

use App\Enums\SituacaoLancamento;
use App\Models\Lancamento;
use App\Models\User;
use App\Services\Financeiro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class BaixaParcialLancamentoTest extends TestCase
{
    use RefreshDatabase;

    public function test_baixa_parcial_nao_quita_e_a_total_quita(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $lancamento = Lancamento::factory()->create(['valor' => 1000, 'situacao' => SituacaoLancamento::Previsto]);
        $financeiro = app(Financeiro::class);

        $financeiro->registrarPagamento($lancamento, $admin, null, 400.0);
        $lancamento->refresh();
        $this->assertSame(400.0, (float) $lancamento->valor_pago);
        $this->assertSame(SituacaoLancamento::Previsto, $lancamento->situacao);

        $financeiro->registrarPagamento($lancamento, $admin, null, 600.0);
        $lancamento->refresh();
        $this->assertSame(SituacaoLancamento::Pago, $lancamento->situacao);
    }

    public function test_baixa_acima_do_saldo_e_recusada(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $lancamento = Lancamento::factory()->create(['valor' => 1000, 'valor_pago' => 900, 'situacao' => SituacaoLancamento::Previsto]);

        $this->expectException(LogicException::class);
        app(Financeiro::class)->registrarPagamento($lancamento, $admin, null, 200.0);
    }
}

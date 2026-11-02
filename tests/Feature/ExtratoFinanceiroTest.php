<?php

namespace Tests\Feature;

use App\Enums\SituacaoLancamento;
use App\Enums\TipoLancamento;
use App\Models\Caixa;
use App\Models\ConexaoOneDrive;
use App\Models\Lancamento;
use App\Models\TransferenciaCaixa;
use App\Models\User;
use App\Services\ExtratoFinanceiro;
use App\Services\OneDrive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ExtratoFinanceiroTest extends TestCase
{
    use RefreshDatabase;

    private function conexaoComPastaDoFinanceiro(): void
    {
        ConexaoOneDrive::query()->create([
            'conta_email' => 'financeiro@djuricadvocacia.test', 'conta_nome' => 'Escritório', 'drive_id' => 'DRIVE',
            'financeiro_item_id' => 'PASTA-FIN', 'financeiro_caminho' => '/DJURIC/Financeiro',
        ]);
    }

    private function lancamentoPago(Caixa $caixa, TipoLancamento $tipo, float $valor, string $data): void
    {
        Lancamento::factory()->create([
            'caixa_id' => $caixa->id, 'tipo' => $tipo, 'valor' => $valor, 'situacao' => SituacaoLancamento::Pago,
            'data_pagamento' => $data, 'data_competencia' => $data,
        ]);
    }

    public function test_arquiva_extrato_de_cada_caixa_e_lancamentos_em_xlsx_e_pdf(): void
    {
        $this->conexaoComPastaDoFinanceiro();
        Caixa::query()->create(['nome' => 'Conta Escritório', 'ativo' => true]);
        Caixa::query()->create(['nome' => 'Conta Felipe', 'ativo' => true]);
        Caixa::query()->create(['nome' => 'Caixa inativo', 'ativo' => false]);

        $this->mock(OneDrive::class, function ($mock): void {
            // 2 caixas ativos x (xlsx + pdf) + lançamentos (xlsx + pdf) = 6 arquivos
            $mock->shouldReceive('enviarArquivo')->times(6)->with('PASTA-FIN', \Mockery::type('string'), \Mockery::type('string'))->andReturn([]);
        });

        $this->assertSame(6, app(ExtratoFinanceiro::class)->arquivarMes(Carbon::parse('2026-10-01')));
    }

    public function test_sem_pasta_do_financeiro_nao_envia_nada(): void
    {
        ConexaoOneDrive::query()->create(['conta_email' => 'x@x.test', 'conta_nome' => 'X', 'drive_id' => 'D']);
        $this->mock(OneDrive::class, fn ($mock) => $mock->shouldNotReceive('enviarArquivo'));

        $this->assertSame(0, app(ExtratoFinanceiro::class)->arquivarMes(Carbon::parse('2026-10-01')));
    }

    public function test_saldo_considera_receitas_despesas_e_transferencias_aprovadas(): void
    {
        $origem = Caixa::query()->create(['nome' => 'Origem', 'ativo' => true]);
        $destino = Caixa::query()->create(['nome' => 'Destino', 'ativo' => true]);
        $this->lancamentoPago($origem, TipoLancamento::Receita, 1000, '2026-09-20');
        $this->lancamentoPago($origem, TipoLancamento::Despesa, 200, '2026-10-05');
        $solicitante = User::factory()->semDoisFatores()->create();
        TransferenciaCaixa::query()->create([
            'caixa_origem_id' => $origem->id, 'caixa_destino_id' => $destino->id, 'valor' => 300, 'data' => '2026-10-10',
            'descricao' => 'Reforço', 'situacao' => TransferenciaCaixa::APROVADA, 'solicitado_por' => $solicitante->id,
        ]);
        TransferenciaCaixa::query()->create([
            'caixa_origem_id' => $origem->id, 'caixa_destino_id' => $destino->id, 'valor' => 999, 'data' => '2026-10-11',
            'descricao' => 'Pendente', 'situacao' => TransferenciaCaixa::PENDENTE, 'solicitado_por' => $solicitante->id,
        ]);

        $extrato = app(ExtratoFinanceiro::class)->extratoDoCaixa($origem, Carbon::parse('2026-10-01'), Carbon::parse('2026-10-31'));

        // Saldo inicial: receita de setembro. Em outubro: despesa de 200 e transferência aprovada de 300 saindo.
        // A transferência pendente não conta.
        $this->assertSame(1000.0, $extrato['saldo_inicial']);
        $this->assertSame(500.0, $extrato['saldo_final']);
        $this->assertCount(2, $extrato['linhas']);
    }

    public function test_botao_gerar_agora_exige_pasta(): void
    {
        ConexaoOneDrive::query()->create(['conta_email' => 'x@x.test', 'conta_nome' => 'X', 'drive_id' => 'D']);
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($administrador)->post(route('configuracoes.financeiro.arquivar'))
            ->assertSessionHasErrors('financeiro');
    }
}

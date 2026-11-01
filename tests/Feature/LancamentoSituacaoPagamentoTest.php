<?php

namespace Tests\Feature;

use App\Enums\SituacaoLancamento;
use App\Enums\TipoLancamento;
use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LancamentoSituacaoPagamentoTest extends TestCase
{
    use RefreshDatabase;

    private function lancamento(string $descricao, SituacaoLancamento $situacao, ?string $vencimento): void
    {
        Lancamento::factory()->create([
            'descricao' => $descricao,
            'tipo' => TipoLancamento::Receita,
            'situacao' => $situacao,
            'data_competencia' => '2020-01-10',
            'data_vencimento' => $vencimento,
            'data_pagamento' => $situacao === SituacaoLancamento::Pago ? '2020-01-10' : null,
        ]);
    }

    public function test_lista_mostra_todos_e_filtra_por_pago_a_pagar_e_vencido(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $this->lancamento('Recebido', SituacaoLancamento::Pago, '2020-01-10');
        $this->lancamento('Previsto no prazo', SituacaoLancamento::Previsto, now()->addMonth()->toDateString());
        $this->lancamento('Previsto vencido', SituacaoLancamento::Previsto, '2020-02-01');

        $this->actingAs($admin)->get(route('financeiro.lancamentos'))
            ->assertOk()->assertSee('Recebido')->assertSee('Previsto no prazo')->assertSee('Previsto vencido');

        $this->actingAs($admin)->get(route('financeiro.lancamentos', ['situacao' => ['pago']]))
            ->assertSee('Recebido')->assertDontSee('Previsto vencido');

        $this->actingAs($admin)->get(route('financeiro.lancamentos', ['situacao' => ['a_pagar']]))
            ->assertSee('Previsto no prazo')->assertDontSee('Previsto vencido');

        $this->actingAs($admin)->get(route('financeiro.lancamentos', ['situacao' => ['vencido']]))
            ->assertSee('Previsto vencido')->assertDontSee('Previsto no prazo');

        $this->actingAs($admin)->get(route('financeiro.lancamentos', ['situacao' => ['a_pagar', 'vencido']]))
            ->assertSee('Previsto no prazo')->assertSee('Previsto vencido')->assertDontSee('Recebido');
    }
}

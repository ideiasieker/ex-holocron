<?php

namespace Tests\Feature;

use App\Enums\EscopoRegraRateio;
use App\Enums\SituacaoLancamento;
use App\Enums\TipoLancamento;
use App\Models\CategoriaLancamento;
use App\Models\Lancamento;
use App\Models\LancamentoRateio;
use App\Models\User;
use App\Services\Financeiro;
use App\Services\RegrasRateio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateioExcluiSalariosTest extends TestCase
{
    use RefreshDatabase;

    public function test_regra_que_exclui_salarios_nao_rateia_o_pagamento_de_salario(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        CategoriaLancamento::query()->create(['nome' => 'Salário', 'eh_salario' => true, 'ativo' => true]);

        $regra = app(RegrasRateio::class)->criar([
            'nome' => 'Faturamento sem salários', 'escopo' => EscopoRegraRateio::Global,
            'excluir_salarios' => true, 'vigencia_inicio' => now()->toDateString(),
        ], [['beneficiario_tipo' => 'usuario', 'beneficiario_id' => $admin->id, 'percentual' => 100]], $admin);

        $salario = Lancamento::factory()->create([
            'tipo' => TipoLancamento::Despesa, 'honorario' => true, 'situacao' => SituacaoLancamento::Previsto,
            'valor' => 1000, 'categoria' => 'Salário', 'regra_rateio_id' => $regra->id,
        ]);
        $honorario = Lancamento::factory()->create([
            'tipo' => TipoLancamento::Receita, 'honorario' => true, 'situacao' => SituacaoLancamento::Previsto,
            'valor' => 1000, 'categoria' => 'Honorários', 'regra_rateio_id' => $regra->id,
        ]);

        app(Financeiro::class)->congelarRateio($salario);
        app(Financeiro::class)->congelarRateio($honorario);

        $this->assertSame(0, LancamentoRateio::query()->where('lancamento_id', $salario->id)->count());
        $this->assertGreaterThan(0, LancamentoRateio::query()->where('lancamento_id', $honorario->id)->count());
    }
}

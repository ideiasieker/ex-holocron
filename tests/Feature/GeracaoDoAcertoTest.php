<?php

namespace Tests\Feature;

use App\Enums\SituacaoLancamento;
use App\Enums\TipoBeneficiario;
use App\Enums\TipoLancamento;
use App\Models\Caixa;
use App\Models\Lancamento;
use App\Models\RegraRateio;
use App\Models\RegraRateioItem;
use App\Models\User;
use App\Services\GeracaoDoAcerto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class GeracaoDoAcertoTest extends TestCase
{
    use RefreshDatabase;

    public function test_gera_a_pagar_no_dia_do_salario_sem_duplicar(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $ana = User::factory()->semDoisFatores()->create(['name' => 'Ana']);
        $caixa = Caixa::query()->create(['nome' => 'Caixa Impostos', 'ativo' => true, 'criado_por' => $admin->id]);
        $regra = RegraRateio::query()->create(['nome' => 'Regra', 'escopo' => 'global', 'vigencia_inicio' => '2026-01-01', 'ativo' => true, 'caixa_id' => $caixa->id]);
        RegraRateioItem::query()->create(['regra_rateio_id' => $regra->id, 'beneficiario_tipo' => TipoBeneficiario::Usuario, 'beneficiario_id' => $ana->id, 'percentual' => 20, 'piso_mensal' => 2000, 'caixa_piso_id' => $caixa->id]);
        Lancamento::factory()->create([
            'tipo' => TipoLancamento::Receita, 'honorario' => true, 'regra_rateio_id' => $regra->id,
            'valor' => 5000, 'valor_pago' => 5000, 'data_competencia' => '2026-10-01', 'data_pagamento' => '2026-10-07',
        ]);

        $dia = Carbon::parse('2026-10-10');
        $this->assertSame(1, app(GeracaoDoAcerto::class)->gerarDoDia($dia, $admin));
        $this->assertSame(0, app(GeracaoDoAcerto::class)->gerarDoDia($dia, $admin));

        $lancamento = Lancamento::query()->where('categoria', 'Acerto de honorários')->sole();
        $this->assertSame(SituacaoLancamento::Previsto, $lancamento->situacao);
        $this->assertSame(2000.0, (float) $lancamento->valor);
        $this->assertSame('2026-10-10', $lancamento->data_vencimento->toDateString());
    }
}

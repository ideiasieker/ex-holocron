<?php

namespace Tests\Feature;

use App\Enums\SituacaoLancamento;
use App\Enums\SituacaoRateio;
use App\Enums\TipoBeneficiario;
use App\Models\Caixa;
use App\Models\Lancamento;
use App\Models\LancamentoRateio;
use App\Models\RegraRateio;
use App\Models\RegraRateioItem;
use App\Models\User;
use App\Services\PrevisaoDePagamentos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PrevisaoDePagamentosTest extends TestCase
{
    use RefreshDatabase;

    public function test_com_piso_o_piso_sai_dia_10_e_o_excedente_no_ultimo_dia_do_mes_seguinte(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $usuario = User::factory()->semDoisFatores()->create();
        $caixa = Caixa::query()->create(['nome' => 'Caixa Teste', 'ativo' => true, 'criado_por' => $admin->id]);
        $regra = RegraRateio::query()->create(['nome' => 'Regra', 'escopo' => 'global', 'vigencia_inicio' => '2026-01-01', 'ativo' => true]);
        RegraRateioItem::query()->create([
            'regra_rateio_id' => $regra->id,
            'beneficiario_tipo' => TipoBeneficiario::Usuario,
            'beneficiario_id' => $usuario->id,
            'percentual' => 100,
            'piso_mensal' => 2000,
            'caixa_piso_id' => $caixa->id,
        ]);

        $lancamento = Lancamento::factory()->create([
            'data_competencia' => '2026-10-10',
            'valor' => 10000,
            'situacao' => SituacaoLancamento::Pago,
        ]);
        LancamentoRateio::query()->create([
            'lancamento_id' => $lancamento->id,
            'regra_rateio_id' => $regra->id,
            'beneficiario_tipo' => TipoBeneficiario::Usuario,
            'beneficiario_id' => $usuario->id,
            'percentual_aplicado' => 30,
            'valor_aplicado' => 3000,
            'situacao' => SituacaoRateio::Pago,
            'congelado_em' => now(),
        ]);

        $previsao = app(PrevisaoDePagamentos::class)->do($usuario, Carbon::parse('2026-10-01'))->values();

        $this->assertSame('2026-11-10', $previsao[0]['data']);
        $this->assertSame(2000.0, $previsao[0]['valor']);
        $this->assertSame('2026-11-30', $previsao[1]['data']);
        $this->assertSame(1000.0, $previsao[1]['valor']);
    }
}

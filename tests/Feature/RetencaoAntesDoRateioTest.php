<?php

namespace Tests\Feature;

use App\Enums\TipoBeneficiario;
use App\Enums\TipoLancamento;
use App\Models\Caixa;
use App\Models\Contato;
use App\Models\RegraRateio;
use App\Models\RegraRateioItem;
use App\Models\RegraRetencao;
use App\Models\User;
use App\Services\Financeiro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RetencaoAntesDoRateioTest extends TestCase
{
    use RefreshDatabase;

    public function test_rateio_incide_sobre_o_valor_liquido_apos_a_retencao(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $usuario = User::factory()->semDoisFatores()->create();
        $origem = Caixa::query()->create(['nome' => 'Caixa Origem', 'ativo' => true, 'criado_por' => $admin->id]);
        $destino = Caixa::query()->create(['nome' => 'Caixa Impostos', 'ativo' => true, 'criado_por' => $admin->id]);
        RegraRetencao::query()->create([
            'nome' => 'Imposto 10%', 'percentual' => 10, 'caixa_destino_id' => $destino->id,
            'vigencia_inicio' => '2026-01-01', 'ativo' => true,
        ]);
        $regra = RegraRateio::query()->create(['nome' => 'Regra', 'escopo' => 'global', 'vigencia_inicio' => '2026-01-01', 'ativo' => true]);
        RegraRateioItem::query()->create([
            'regra_rateio_id' => $regra->id, 'beneficiario_tipo' => TipoBeneficiario::Usuario,
            'beneficiario_id' => $usuario->id, 'percentual' => 100,
        ]);

        $lancamento = app(Financeiro::class)->lancar([
            'tipo' => TipoLancamento::Receita, 'descricao' => 'Honorário', 'valor' => 1000,
            'data_competencia' => '2026-10-10', 'caixa_id' => $origem->id, 'regra_rateio_id' => $regra->id,
            'honorario' => true, 'contato_id' => Contato::factory()->create()->id,
        ], $admin);

        $this->assertSame(900.0, (float) $lancamento->rateio()->sum('valor_aplicado'));
    }
}

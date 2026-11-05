<?php

namespace Tests\Feature;

use App\Enums\TipoBeneficiario;
use App\Models\Caixa;
use App\Models\RegraRateio;
use App\Models\RegraRateioItem;
use App\Models\User;
use App\Services\GarantiaMensalRateio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class GarantiaMensalRateioTest extends TestCase
{
    use RefreshDatabase;

    public function test_lanca_a_diferenca_do_piso_no_caixa_escolhido_uma_unica_vez(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $usuario = User::factory()->semDoisFatores()->create(['name' => 'Ana Silva']);
        $caixa = Caixa::query()->create(['nome' => 'Caixa Impostos', 'ativo' => true, 'criado_por' => $admin->id]);
        $regra = RegraRateio::query()->create(['nome' => 'Regra teste', 'escopo' => 'global', 'vigencia_inicio' => '2026-01-01', 'ativo' => true]);
        RegraRateioItem::query()->create([
            'regra_rateio_id' => $regra->id,
            'beneficiario_tipo' => TipoBeneficiario::Usuario,
            'beneficiario_id' => $usuario->id,
            'percentual' => 100,
            'piso_mensal' => 2000,
            'caixa_piso_id' => $caixa->id,
        ]);

        $mes = Carbon::parse('2026-10-15');
        $garantia = app(GarantiaMensalRateio::class);

        $this->assertSame(1, $garantia->fechar($mes, $admin));
        $this->assertSame(0, $garantia->fechar($mes, $admin));
    }
}

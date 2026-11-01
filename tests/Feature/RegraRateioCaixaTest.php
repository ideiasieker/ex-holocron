<?php

namespace Tests\Feature;

use App\Enums\EscopoRegraRateio;
use App\Exceptions\RateioInvalidoException;
use App\Models\Caixa;
use App\Models\RegraRateio;
use App\Models\User;
use App\Services\RegrasRateio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegraRateioCaixaTest extends TestCase
{
    use RefreshDatabase;

    public function test_regra_por_caixa_exige_o_caixa(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $caixa = Caixa::query()->create(['nome' => 'CR - Criminal', 'ativo' => true]);

        $this->expectException(RateioInvalidoException::class);
        app(RegrasRateio::class)->criar([
            'nome' => 'Sem caixa', 'escopo' => EscopoRegraRateio::Caixa, 'vigencia_inicio' => now()->toDateString(),
        ], [['beneficiario_tipo' => 'usuario', 'beneficiario_id' => $admin->id, 'percentual' => 100]], $admin);
    }

    public function test_regra_por_caixa_e_salva_com_o_caixa(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $caixa = Caixa::query()->create(['nome' => 'CR - Criminal', 'ativo' => true]);

        $regra = app(RegrasRateio::class)->criar([
            'nome' => 'Criminal', 'escopo' => EscopoRegraRateio::Caixa, 'caixa_id' => $caixa->id, 'vigencia_inicio' => now()->toDateString(),
        ], [['beneficiario_tipo' => 'usuario', 'beneficiario_id' => $admin->id, 'percentual' => 100]], $admin);

        $this->assertSame($caixa->id, RegraRateio::query()->findOrFail($regra->id)->caixa_id);
    }
}

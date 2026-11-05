<?php

namespace Tests\Feature;

use App\Enums\TipoBeneficiario;
use App\Enums\TipoLancamento;
use App\Models\Caixa;
use App\Models\Contato;
use App\Models\Lancamento;
use App\Models\RegraRateio;
use App\Models\RegraRateioItem;
use App\Models\User;
use App\Services\AcertoMensalHonorarios;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AcertoMensalHonorariosTest extends TestCase
{
    use RefreshDatabase;

    public function test_acerto_segue_o_exemplo_50_30_20_com_piso_de_2000(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $a = User::factory()->semDoisFatores()->create(['name' => 'Ana']);
        $b = User::factory()->semDoisFatores()->create(['name' => 'Bruno']);
        $c = User::factory()->semDoisFatores()->create(['name' => 'Carla']);
        $caixa = Caixa::query()->create(['nome' => 'Caixa Impostos', 'ativo' => true, 'criado_por' => $admin->id]);
        $regra = RegraRateio::query()->create(['nome' => 'Regra', 'escopo' => 'global', 'vigencia_inicio' => '2026-01-01', 'ativo' => true]);
        RegraRateioItem::query()->create(['regra_rateio_id' => $regra->id, 'beneficiario_tipo' => TipoBeneficiario::Usuario, 'beneficiario_id' => $a->id, 'percentual' => 20, 'piso_mensal' => 2000, 'caixa_piso_id' => $caixa->id]);
        RegraRateioItem::query()->create(['regra_rateio_id' => $regra->id, 'beneficiario_tipo' => TipoBeneficiario::Usuario, 'beneficiario_id' => $b->id, 'percentual' => 50]);
        RegraRateioItem::query()->create(['regra_rateio_id' => $regra->id, 'beneficiario_tipo' => TipoBeneficiario::Usuario, 'beneficiario_id' => $c->id, 'percentual' => 30]);

        $contato = Contato::factory()->create();
        foreach ([['2026-10-07', 5000], ['2026-10-20', 10000]] as [$data, $valor]) {
            Lancamento::factory()->create([
                'tipo' => TipoLancamento::Receita, 'honorario' => true, 'contato_id' => $contato->id,
                'regra_rateio_id' => $regra->id, 'valor' => $valor, 'valor_pago' => $valor,
                'data_competencia' => '2026-10-01', 'data_pagamento' => $data,
            ]);
        }

        $linhas = app(AcertoMensalHonorarios::class)->calcular($regra, Carbon::parse('2026-10-01'));
        $soma = fn (string $nome, string $data) => $linhas->where('beneficiario', $nome)->where('data', $data)->sum('valor');

        $this->assertSame(2000.0, $soma('Ana', '2026-10-10'));
        $this->assertSame(1875.0, $soma('Bruno', '2026-10-15'));
        $this->assertSame(1125.0, $soma('Carla', '2026-10-15'));
        $this->assertSame(1000.0, $soma('Ana', '2026-10-31'));
        $this->assertSame(5625.0, $soma('Bruno', '2026-10-31'));
        $this->assertSame(3375.0, $soma('Carla', '2026-10-31'));
    }
}

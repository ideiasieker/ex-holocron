<?php

namespace Tests\Feature;

use App\Enums\EscopoRegraRateio;
use App\Enums\Perfil;
use App\Enums\SituacaoLancamento;
use App\Enums\SituacaoRateio;
use App\Enums\TipoLancamento;
use App\Models\CategoriaLancamento;
use App\Models\Lancamento;
use App\Models\LancamentoRateio;
use App\Models\User;
use App\Services\Financeiro;
use App\Services\RegrasRateio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HonorariosAReceberKpiTest extends TestCase
{
    use RefreshDatabase;

    public function test_kpi_mostra_o_honorario_em_aberto_e_zera_quando_e_pago(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        CategoriaLancamento::query()->create(['nome' => 'Salário', 'eh_salario' => true, 'ativo' => true]);

        $regra = app(RegrasRateio::class)->criar([
            'nome' => 'Honorários do advogado', 'escopo' => EscopoRegraRateio::Global,
            'excluir_salarios' => true, 'vigencia_inicio' => now()->toDateString(),
        ], [['beneficiario_tipo' => 'usuario', 'beneficiario_id' => $advogado->id, 'percentual' => 100]], $admin);

        $honorario = Lancamento::factory()->create([
            'tipo' => TipoLancamento::Receita, 'honorario' => true, 'situacao' => SituacaoLancamento::Previsto,
            'valor' => 1000, 'categoria' => 'Honorários', 'regra_rateio_id' => $regra->id,
        ]);
        app(Financeiro::class)->congelarRateio($honorario);

        $this->actingAs($advogado)->get(route('inicio'))
            ->assertOk()
            ->assertSee('A receber (honorários)')
            ->assertSee('R$ 1.000,00');

        LancamentoRateio::query()->where('lancamento_id', $honorario->id)->update(['situacao' => SituacaoRateio::Pago]);

        $this->actingAs($advogado)->get(route('inicio'))
            ->assertOk()
            ->assertSee('R$ 0,00')
            ->assertDontSee('R$ 1.000,00');
    }

    public function test_quem_nao_tem_honorario_nao_ve_o_kpi(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->get(route('inicio'))
            ->assertOk()
            ->assertDontSee('A receber (honorários)');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParcelasComDatasInformadasTest extends TestCase
{
    use RefreshDatabase;

    public function test_parcelas_gravam_as_datas_e_valores_informados(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $contato = Contato::factory()->create();

        $this->actingAs($admin)->post(route('financeiro.lancamentos.store'), [
            'tipo' => 'receita', 'contato_id' => $contato->id, 'descricao' => 'Contrato',
            'valor' => '1.000,00', 'parcelas' => 2, 'data_competencia' => '2026-10-01',
            'parcelas_data' => ['2026-10-10', '2026-12-05'],
            'parcelas_valor' => ['400,00', '600,00'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['2026-10-10', '2026-12-05'], Lancamento::query()->orderBy('parcela')->get()->map(fn ($l) => $l->data_vencimento->toDateString())->all());
        $this->assertSame(['400.00', '600.00'], Lancamento::query()->orderBy('parcela')->pluck('valor')->map(fn ($v) => number_format((float) $v, 2, '.', ''))->all());
    }

    public function test_valores_que_nao_somam_o_total_sao_recusados(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $contato = Contato::factory()->create();

        $this->actingAs($admin)->post(route('financeiro.lancamentos.store'), [
            'tipo' => 'receita', 'contato_id' => $contato->id, 'descricao' => 'Contrato',
            'valor' => '1.000,00', 'parcelas' => 2, 'data_competencia' => '2026-10-01',
            'parcelas_valor' => ['400,00', '500,00'],
        ])->assertSessionHasErrors('parcelas_valor');
    }
}

<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Contato;
use App\Models\Lancamento;
use App\Models\LancamentoRateio;
use App\Models\RegraRateio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class FinanceiroTelasTest extends TestCase
{
    use RefreshDatabase;

    public function test_regra_lancamento_honorario_baixa_e_pagamento(): void
    {
        Queue::fake();
        $admin = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Administrador]);
        $felipe = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado, 'name' => 'Felipe']);
        $glaucia = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado, 'name' => 'Gláucia']);

        $this->actingAs($admin)->post(route('financeiro.regras.store'), [
            'nome' => 'Criminal padrão', 'escopo' => 'global', 'vigencia_inicio' => today()->format('Y-m-d'),
            'itens' => [['usuario_id' => $felipe->id, 'percentual' => '80'], ['usuario_id' => $glaucia->id, 'percentual' => '20'], []],
        ])->assertSessionHasNoErrors();
        $regra = RegraRateio::query()->firstOrFail();

        // Soma diferente de 100%: recusada.
        $this->actingAs($admin)->post(route('financeiro.regras.store'), ['nome' => 'Errada', 'escopo' => 'global', 'vigencia_inicio' => today()->format('Y-m-d'), 'itens' => [['usuario_id' => $felipe->id, 'percentual' => '70']]])
            ->assertSessionHasErrors('itens');

        $this->actingAs($admin)->post(route('financeiro.lancamentos.store'), [
            'tipo' => 'receita', 'honorario' => '1', 'contato_id' => Contato::factory()->create()->id, 'descricao' => 'Honorários iniciais', 'valor' => '2.500,00',
            'data_competencia' => today()->format('Y-m-d'), 'regra_rateio_id' => $regra->id,
        ])->assertSessionHasNoErrors();
        $lancamento = Lancamento::query()->firstOrFail();
        $this->assertSame(['2000.00', '500.00'], LancamentoRateio::query()->orderBy('id')->pluck('valor_aplicado')->all());

        // Gláucia vê só a própria linha.
        $this->actingAs($glaucia)->get(route('financeiro.lancamentos.show', $lancamento))->assertForbidden();

        $this->actingAs($admin)->post(route('financeiro.lancamentos.pagar', $lancamento))->assertSessionHasNoErrors();
        $this->actingAs($admin)->get(route('financeiro.livro-caixa'))->assertOk()->assertSee('Honorários iniciais')->assertSee('R$ 2.500,00');

        $linha = LancamentoRateio::query()->where('beneficiario_id', $felipe->id)->firstOrFail();
        $this->actingAs($admin)->post(route('financeiro.honorarios.pagar', $linha))->assertSessionHasNoErrors();
        $this->assertSame('pago', $linha->fresh()->situacao->value);

        $this->actingAs($admin)->get(route('financeiro.honorarios'))->assertOk()->assertSee('Gláucia');
        $this->actingAs($admin)->get(route('configuracoes.financeiro.index'))->assertOk()->assertSee('Criminal padrão');
        $this->actingAs($admin)->get(route('financeiro.lancamentos'))->assertOk()->assertSee('Honorários iniciais');
    }

    public function test_parcelas_somam_o_total(): void
    {
        Queue::fake();
        $admin = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Administrador]);

        $this->actingAs($admin)->post(route('financeiro.lancamentos.store'), ['tipo' => 'receita', 'contato_id' => Contato::factory()->create()->id, 'descricao' => 'Contrato', 'valor' => '1.000,00', 'parcelas' => 3, 'data_competencia' => today()->format('Y-m-d')])
            ->assertSessionHasNoErrors();

        $this->assertSame(['333.33', '333.33', '333.34'], Lancamento::query()->orderBy('parcela')->pluck('valor')->all());
    }
}

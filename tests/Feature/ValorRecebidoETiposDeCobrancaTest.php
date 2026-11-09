<?php

namespace Tests\Feature;

use App\Enums\EscopoRegraRateio;
use App\Enums\FormaCobranca;
use App\Enums\SituacaoLancamento;
use App\Enums\TipoLancamento;
use App\Models\FormaPagamento;
use App\Models\Lancamento;
use App\Models\LancamentoRateio;
use App\Models\User;
use App\Services\Financeiro;
use App\Services\RegrasRateio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValorRecebidoETiposDeCobrancaTest extends TestCase
{
    use RefreshDatabase;

    public function test_rateio_parte_do_valor_recebido_e_nao_do_cobrado(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $regra = app(RegrasRateio::class)->criar([
            'nome' => 'Faturamento', 'escopo' => EscopoRegraRateio::Global, 'vigencia_inicio' => now()->toDateString(),
        ], [['beneficiario_tipo' => 'usuario', 'beneficiario_id' => $admin->id, 'percentual' => 100]], $admin);

        // Cobrado 1.000,00; o banco descontou 30,00 de taxa: recebido 970,00. O rateio é sobre 970,00.
        $honorario = Lancamento::factory()->create([
            'tipo' => TipoLancamento::Receita, 'honorario' => true, 'situacao' => SituacaoLancamento::Previsto,
            'valor' => 1000, 'valor_recebido' => 970, 'categoria' => 'Honorários', 'regra_rateio_id' => $regra->id,
        ]);

        app(Financeiro::class)->congelarRateio($honorario);

        $this->assertSame('970.00', number_format((float) LancamentoRateio::query()->where('lancamento_id', $honorario->id)->sum('valor_aplicado'), 2, '.', ''));
    }

    public function test_forma_de_pagamento_exige_o_tipo_da_cobranca(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.listas.store', 'formas-pagamento'), ['nome' => 'Sem tipo'])
            ->assertSessionHasErrors('tipo');

        $this->actingAs($admin)->post(route('configuracoes.listas.store', 'formas-pagamento'), ['nome' => 'Inicial + êxito 20%', 'tipo' => 'inicial_exito'])
            ->assertSessionHasNoErrors();

        $this->assertSame(FormaCobranca::InicialExito, FormaPagamento::query()->where('nome', 'Inicial + êxito 20%')->firstOrFail()->tipo);
    }

    public function test_tipos_de_forma_de_cobranca(): void
    {
        $this->assertFalse(FormaCobranca::ProBono->geraHonorario());
        $this->assertTrue(FormaCobranca::Inicial->geraHonorario());
        $this->assertTrue(FormaCobranca::InicialExito->temExito());
        $this->assertTrue(FormaCobranca::SemInicialExito->temExito());
        $this->assertFalse(FormaCobranca::Avista->temExito());
        $this->assertTrue(FormaCobranca::InicialParcelamento->temParcelamento());
    }
}

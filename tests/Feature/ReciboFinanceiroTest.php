<?php

namespace Tests\Feature;

use App\Enums\SituacaoLancamento;
use App\Models\Contato;
use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReciboFinanceiroTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->administrador()->semDoisFatores()->create();
    }

    public function test_recibo_sai_para_lancamento_pago(): void
    {
        $pago = Lancamento::factory()->create([
            'descricao' => 'Honorários de março',
            'valor' => 1500,
            'situacao' => SituacaoLancamento::Pago,
            'data_pagamento' => '2026-11-05',
            'contato_id' => Contato::factory()->create(['nome' => 'Maria Silva'])->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('financeiro.lancamentos.recibo', $pago))
            ->assertOk()
            ->assertSee('Honorários de março')
            ->assertSee('Maria Silva')
            ->assertSee('1.500,00');
    }

    public function test_recibo_nao_sai_para_lancamento_nao_pago(): void
    {
        $previsto = Lancamento::factory()->create(['situacao' => SituacaoLancamento::Previsto]);

        $this->actingAs($this->admin)
            ->get(route('financeiro.lancamentos.recibo', $previsto))
            ->assertNotFound();
    }

    public function test_lista_de_recibos_mostra_so_os_pagos(): void
    {
        $pago = Lancamento::factory()->create(['descricao' => 'Pago aqui', 'situacao' => SituacaoLancamento::Pago, 'data_pagamento' => '2026-11-05']);
        $previsto = Lancamento::factory()->create(['descricao' => 'Ainda previsto', 'situacao' => SituacaoLancamento::Previsto]);

        $this->actingAs($this->admin)
            ->get(route('financeiro.recibos'))
            ->assertOk()
            ->assertSee('Pago aqui')
            ->assertDontSee('Ainda previsto');
    }

    public function test_menu_financeiro_tem_recibos_e_nota_fiscal(): void
    {
        $this->actingAs($this->admin)
            ->get(route('financeiro.recibos'))
            ->assertSee('Recibos')
            ->assertSee('Nota fiscal');
    }
}

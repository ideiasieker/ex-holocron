<?php

namespace Tests\Feature;

use App\Enums\SituacaoLancamento;
use App\Enums\TipoLancamento;
use App\Models\Contato;
use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LivroCaixaBuscaTest extends TestCase
{
    use RefreshDatabase;

    private function lancamento(array $dados): Lancamento
    {
        return Lancamento::factory()->create([
            'tipo' => TipoLancamento::Receita,
            'situacao' => SituacaoLancamento::Pago,
            'valor' => 100,
            ...$dados,
        ]);
    }

    public function test_busca_por_nome_cpf_e_data_e_exporta_csv_em_ordem_de_data(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $cliente = Contato::factory()->create(['nome' => 'Maria Aparecida Teste', 'cpf_cnpj' => '12345678909']);

        $this->lancamento(['descricao' => 'Honorários de março', 'contato_id' => $cliente->id, 'data_pagamento' => '2026-03-10']);
        $this->lancamento(['descricao' => 'Despesa de postagem', 'tipo' => TipoLancamento::Despesa, 'data_pagamento' => '2026-01-05']);

        $this->actingAs($admin)->get(route('financeiro.livro-caixa', ['q' => 'Maria']))
            ->assertOk()->assertSee('Honorários de março')->assertDontSee('Despesa de postagem');

        $this->actingAs($admin)->get(route('financeiro.livro-caixa', ['q' => '12345678909']))
            ->assertOk()->assertSee('Honorários de março');

        $this->actingAs($admin)->get(route('financeiro.livro-caixa', ['q' => '10/03/2026']))
            ->assertOk()->assertSee('Honorários de março')->assertDontSee('Despesa de postagem');

        $this->actingAs($admin)->get(route('financeiro.livro-caixa'))
            ->assertOk()->assertSeeInOrder(['Despesa de postagem', 'Honorários de março']);

        $resposta = $this->actingAs($admin)->get(route('financeiro.livro-caixa', ['formato' => 'csv']));
        $resposta->assertOk();
        $resposta->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Data;Descrição;Tipo', $resposta->streamedContent());
    }
}

<?php

namespace Tests\Feature;

use App\Enums\SituacaoLancamento;
use App\Enums\TipoLancamento;
use App\Models\Caixa;
use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaixaFiltroTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_filtra_por_um_ou_mais_caixas(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $novos = Caixa::query()->create(['nome' => 'N - Novos', 'ativo' => true]);
        $criminal = Caixa::query()->create(['nome' => 'CR - Criminal', 'ativo' => true]);

        $base = ['tipo' => TipoLancamento::Receita, 'situacao' => SituacaoLancamento::Previsto, 'data_competencia' => now()->toDateString(), 'valor' => 100];
        Lancamento::factory()->create([...$base, 'descricao' => 'Lançamento de novos', 'caixa_id' => $novos->id]);
        Lancamento::factory()->create([...$base, 'descricao' => 'Lançamento criminal', 'caixa_id' => $criminal->id]);

        $this->actingAs($admin)->get(route('financeiro.lancamentos', ['caixa' => [$novos->id]]))
            ->assertOk()->assertSee('Lançamento de novos')->assertDontSee('Lançamento criminal');

        $this->actingAs($admin)->get(route('financeiro.lancamentos', ['caixa' => [$novos->id, $criminal->id]]))
            ->assertOk()->assertSee('Lançamento de novos')->assertSee('Lançamento criminal');
    }
}

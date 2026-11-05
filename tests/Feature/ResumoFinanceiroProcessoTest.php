<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\SituacaoLancamento;
use App\Enums\TipoLancamento;
use App\Models\Lancamento;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResumoFinanceiroProcessoTest extends TestCase
{
    use RefreshDatabase;

    public function test_honorarios_mostram_faturado_e_a_faturar_e_comum_ve_zero(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $comum = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $processo = Processo::factory()->create();
        Lancamento::factory()->create(['processo_id' => $processo->id, 'honorario' => true, 'tipo' => TipoLancamento::Receita, 'valor' => 1000, 'situacao' => SituacaoLancamento::Pago]);
        Lancamento::factory()->create(['processo_id' => $processo->id, 'honorario' => true, 'tipo' => TipoLancamento::Receita, 'valor' => 500, 'situacao' => SituacaoLancamento::Previsto]);

        $this->actingAs($admin)->get(route('processos.show', $processo))
            ->assertOk()
            ->assertSee('R$ 1.000,00')
            ->assertSee('R$ 500,00');

        $this->actingAs($comum)->get(route('processos.show', $processo))
            ->assertOk()
            ->assertDontSee('R$ 1.000,00');
    }
}

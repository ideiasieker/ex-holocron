<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceiroEstagiarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_extrato_mostra_o_total_de_salarios_por_estagiario(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $estagiaria = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Estagiario, 'name' => 'Ana Estagiária']);
        Lancamento::factory()->create(['estagiario_id' => $estagiaria->id, 'valor' => 800, 'data_competencia' => now()->startOfMonth()->toDateString()]);
        Lancamento::factory()->create(['estagiario_id' => $estagiaria->id, 'valor' => 800, 'data_competencia' => now()->startOfMonth()->toDateString()]);
        Lancamento::factory()->create(['estagiario_id' => null, 'valor' => 5000, 'data_competencia' => now()->startOfMonth()->toDateString()]);

        $this->actingAs($admin)->get(route('financeiro.estagiarios'))
            ->assertOk()
            ->assertSee('Ana Estagiária')
            ->assertSee('R$ 1.600,00');
    }

    public function test_extrato_exporta_em_csv(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $estagiaria = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Estagiario, 'name' => 'Ana Estagiária']);
        Lancamento::factory()->create(['estagiario_id' => $estagiaria->id, 'data_competencia' => now()->startOfMonth()->toDateString()]);

        $csv = $this->actingAs($admin)->get(route('financeiro.estagiarios', ['formato' => 'csv']))->assertOk()->streamedContent();

        $this->assertStringContainsString('Ana Estagiária', $csv);
    }
}

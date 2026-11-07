<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Http\Controllers\RelatorioController;
use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelatoriosTest extends TestCase
{
    use RefreshDatabase;

    public function test_todos_abrem_e_exportam_csv(): void
    {
        $admin = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Administrador]);
        Lancamento::factory()->create(['descricao' => 'Honorário teste', 'honorario' => true]);

        foreach (array_keys(RelatorioController::RELATORIOS) as $relatorio) {
            $this->actingAs($admin)->get(route('relatorios.show', $relatorio))->assertOk();
        }

        $csv = $this->actingAs($admin)->get(route('relatorios.show', ['honorarios', 'formato' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('Honorário teste', $csv);
    }

    public function test_relatorios_com_valores_so_para_admin_e_advogado_principal(): void
    {
        $financeiro = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Financeiro]);

        $this->actingAs($financeiro)->get(route('relatorios.show', 'tarefas'))->assertForbidden();
        $this->actingAs($financeiro)->get(route('relatorios.show', 'honorarios'))->assertForbidden();
    }
}

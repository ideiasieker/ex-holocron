<?php

namespace Tests\Feature;

use App\Enums\TipoOabMonitorada;
use App\Models\OabMonitorada;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OabsVariasTest extends TestCase
{
    use RefreshDatabase;

    public function test_advogado_com_mais_de_uma_oab_mostra_cada_uma_com_seu_numero(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $advogado = User::factory()->semDoisFatores()->create(['name' => 'Felipe Costa', 'oab_numero' => '111111', 'oab_uf' => 'SP']);

        OabMonitorada::create(['tipo' => TipoOabMonitorada::Advogado, 'usuario_id' => $advogado->id, 'oab_numero' => '222222', 'oab_uf' => 'RJ']);
        OabMonitorada::create(['tipo' => TipoOabMonitorada::Advogado, 'usuario_id' => $advogado->id]);

        $this->actingAs($admin)->get(route('configuracoes.integracoes.oabs.index'))
            ->assertOk()
            ->assertSee('OAB/SP 111111')
            ->assertSee('OAB/RJ 222222')
            ->assertSee('data-busca', false)
            ->assertSee('Busca e filtros');
    }

    public function test_linha_sem_numero_proprio_usa_o_cadastro_do_usuario(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['oab_numero' => '333333', 'oab_uf' => 'MG']);
        $oab = OabMonitorada::create(['tipo' => TipoOabMonitorada::Advogado, 'usuario_id' => $advogado->id]);

        $this->assertSame('OAB/MG 333333', $oab->inscricao());
    }
}

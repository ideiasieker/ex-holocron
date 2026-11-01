<?php

namespace Tests\Feature;

use App\Models\OabMonitorada;
use App\Models\User;
use App\Models\UsuarioOab;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OabMesmoAdvogadoTest extends TestCase
{
    use RefreshDatabase;

    public function test_advogado_recebe_outra_oab_em_outra_seccional_na_mesma_linha_dele(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $advogada = User::factory()->semDoisFatores()->create(['oab_numero' => '123456', 'oab_uf' => 'RJ']);

        $this->actingAs($admin)->post(route('configuracoes.integracoes.oabs.store'), [
            'origem' => 'usuario', 'usuario_id' => $advogada->id, 'destinatarios' => [$advogada->id],
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post(route('configuracoes.integracoes.oabs.store'), [
            'origem' => 'usuario', 'usuario_id' => $advogada->id, 'oab_numero' => '654321', 'oab_uf' => 'SP', 'destinatarios' => [$advogada->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, OabMonitorada::query()->where('usuario_id', $advogada->id)->count());
        $this->assertSame(1, UsuarioOab::query()->where('usuario_id', $advogada->id)->count());
    }

    public function test_mesma_oab_repetida_so_pede_para_trocar_quem_recebe(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $advogada = User::factory()->semDoisFatores()->create(['oab_numero' => '123456', 'oab_uf' => 'RJ']);

        $this->actingAs($admin)->post(route('configuracoes.integracoes.oabs.store'), [
            'origem' => 'usuario', 'usuario_id' => $advogada->id, 'destinatarios' => [$advogada->id],
        ]);

        $this->actingAs($admin)->post(route('configuracoes.integracoes.oabs.store'), [
            'origem' => 'usuario', 'usuario_id' => $advogada->id, 'oab_numero' => '123456', 'oab_uf' => 'RJ', 'destinatarios' => [$advogada->id],
        ])->assertSessionHasErrors(['oab_numero'], null, 'nova');

        $this->assertSame(1, OabMonitorada::query()->where('usuario_id', $advogada->id)->count());
    }
}

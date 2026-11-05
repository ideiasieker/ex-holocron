<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConfiguracaoFinanceiroTest extends TestCase
{
    use RefreshDatabase;

    public function test_configuracoes_financeiro_reune_caixas_retencoes_rateio_webhook_e_mercado_pago(): void
    {
        $admin = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Administrador]);

        $this->actingAs($admin)->get(route('configuracoes.financeiro.index'))
            ->assertOk()
            ->assertSee('Caixas')
            ->assertSee(route('financeiro.retencoes.index'), false)
            ->assertSee('Regras de rateio')
            ->assertSee('Webhook')
            ->assertSee('Mercado Pago');
    }
}

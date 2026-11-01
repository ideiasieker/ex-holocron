<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PainelInicial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PainelInicialTest extends TestCase
{
    use RefreshDatabase;

    public function test_salva_ordem_e_oculta_blocos_na_tela_inicial(): void
    {
        $usuario = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($usuario)->put(route('configuracoes.aparencia.painel'), [
            'blocos' => [
                ['chave' => 'notificacoes', 'visivel' => 1],
                ['chave' => 'atalhos', 'visivel' => 0],
            ],
        ])->assertRedirect();

        $ordem = PainelInicial::ordem($usuario);
        $this->assertSame('notificacoes', $ordem[0]['chave']);
        $this->assertFalse(collect($ordem)->firstWhere('chave', 'atalhos')['visivel']);

        $this->actingAs($usuario)->get('/')->assertOk()->assertDontSee('Atalhos');
    }
}

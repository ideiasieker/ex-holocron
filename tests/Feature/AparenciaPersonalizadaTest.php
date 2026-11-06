<?php

namespace Tests\Feature;

use App\Models\PreferenciaVisual;
use App\Models\User;
use App\Support\TemaVisual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AparenciaPersonalizadaTest extends TestCase
{
    use RefreshDatabase;

    public function test_cor_personalizada_vai_para_a_pagina_e_pode_voltar_ao_atual(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->put(route('configuracoes.aparencia.salvar'), [
            'cores' => ['acento' => '#3F7A74', 'titulo' => '#000000', 'texto' => '#595959'],
        ])->assertRedirect();

        $this->assertSame(['acento' => '#3F7A74'], PreferenciaVisual::query()->where('user_id', $admin->id)->value('cores'));

        $this->actingAs($admin)->get('/')->assertSee('--color-acento: #3F7A74', false);

        $this->actingAs($admin)->delete(route('configuracoes.aparencia.restaurar'))->assertRedirect();
        $this->assertNull(PreferenciaVisual::query()->where('user_id', $admin->id)->value('cores'));
        $this->assertSame('', TemaVisual::css($admin));
    }

    public function test_recusa_cor_invalida_e_aplica_um_tema_pronto(): void
    {
        $usuario = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($usuario)->put(route('configuracoes.aparencia.salvar'), ['cores' => ['acento' => 'vermelho']])
            ->assertSessionHasErrors('cores.acento');

        $this->actingAs($usuario)->post(route('configuracoes.aparencia.tema', 'verde-agua'))->assertRedirect();
        $this->assertSame(TemaVisual::coresDoTema('verde-agua'), PreferenciaVisual::query()->where('user_id', $usuario->id)->value('cores'));
        $this->assertSame('verde-agua', TemaVisual::temaDoUsuario($usuario->fresh()));
    }

    public function test_tema_atual_limpa_as_cores_e_tema_inexistente_nao_existe(): void
    {
        $usuario = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($usuario)->post(route('configuracoes.aparencia.tema', 'azul-ouro'))->assertRedirect();
        $this->actingAs($usuario)->post(route('configuracoes.aparencia.tema', 'atual'))->assertRedirect();

        $this->assertNull(PreferenciaVisual::query()->where('user_id', $usuario->id)->value('cores'));
        $this->assertSame('atual', TemaVisual::temaDoUsuario($usuario->fresh()));

        $this->actingAs($usuario)->post('/configuracoes/aparencia/tema/nao-existe')->assertNotFound();
    }

    public function test_pagina_de_aparencia_lista_os_temas(): void
    {
        $usuario = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($usuario)->get(route('configuracoes.aparencia'))
            ->assertOk()
            ->assertSee('Azul e ouro')
            ->assertSee('Terracota e grafite')
            ->assertSee('Verde-floresta e ouro')
            ->assertDontSee('Tema de teste');
    }
}

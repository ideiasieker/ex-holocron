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
            'cores' => ['acento' => '#3F7A74', 'titulo' => '#000000', 'texto' => '#595956'],
        ])->assertRedirect();

        $this->assertSame(['acento' => '#3F7A74'], PreferenciaVisual::query()->where('user_id', $admin->id)->value('cores'));

        $this->actingAs($admin)->get('/')->assertSee('--color-acento: #3F7A74', false);

        $this->actingAs($admin)->delete(route('configuracoes.aparencia.restaurar'))->assertRedirect();
        $this->assertNull(PreferenciaVisual::query()->where('user_id', $admin->id)->value('cores'));
        $this->assertSame('', TemaVisual::css($admin));
    }

    public function test_recusa_cor_invalida_e_aplica_tema_de_teste(): void
    {
        $usuario = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($usuario)->put(route('configuracoes.aparencia.salvar'), ['cores' => ['acento' => 'vermelho']])
            ->assertSessionHasErrors('cores.acento');

        $this->actingAs($usuario)->post(route('configuracoes.aparencia.teste'))->assertRedirect();
        $this->assertSame(TemaVisual::TESTE, PreferenciaVisual::query()->where('user_id', $usuario->id)->value('cores'));
    }
}

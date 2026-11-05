<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeusPagamentosTest extends TestCase
{
    use RefreshDatabase;

    public function test_tela_meus_pagamentos_abre_para_o_usuario_logado(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->get(route('financeiro.meus-pagamentos', ['mes' => 11, 'ano' => 2026]))
            ->assertOk()
            ->assertSee('Já pago')
            ->assertSee('A pagar');
    }
}

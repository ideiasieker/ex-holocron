<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormasPagamentoListaTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_de_formas_de_pagamento_abre(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->get(route('configuracoes.listas.index', 'formas-pagamento'))
            ->assertOk()
            ->assertSee('Cartão de Crédito');
    }
}

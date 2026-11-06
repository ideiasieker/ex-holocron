<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Contato;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContatoPaginacaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_de_contatos_tem_quantidade_por_pagina_com_todos_e_textos_em_portugues(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        Contato::factory()->count(30)->create();

        $this->actingAs($advogado)->get(route('contatos.index'))
            ->assertOk()
            ->assertSee('Por página')
            ->assertSee('>Todos<', false)
            ->assertSee('Mostrando')
            ->assertDontSee('Showing');
    }

    public function test_todos_mostra_todos_os_contatos_numa_pagina(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        Contato::factory()->count(30)->create();
        $ultimo = Contato::factory()->create(['nome' => 'Contato Sem Paginacao']);

        $this->actingAs($advogado)->get(route('contatos.index', ['por_pagina' => 'todos']))
            ->assertOk()
            ->assertSee($ultimo->nome);
    }
}

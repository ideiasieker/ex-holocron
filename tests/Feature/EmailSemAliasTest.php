<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailSemAliasTest extends TestCase
{
    use RefreshDatabase;

    public function test_sem_alias_o_botao_escrever_aparece_e_o_formulario_fica_desativado(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->get(route('mensagens.index', ['aba' => 'email']))
            ->assertOk()
            ->assertSee('+ Escrever');

        $this->actingAs($usuario)->get(route('mensagens.email.novo'))
            ->assertOk()
            ->assertSee('Nenhum endereço de e-mail está ligado ao seu usuário')
            ->assertSee('<fieldset disabled', false);
    }
}

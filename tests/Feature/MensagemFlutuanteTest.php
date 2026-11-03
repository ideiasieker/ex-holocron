<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MensagemFlutuanteTest extends TestCase
{
    use RefreshDatabase;

    public function test_widget_mostra_so_mensagens_internas(): void
    {
        $usuario = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($usuario)->get(route('mensagens.index', ['embed' => 1]))
            ->assertOk()
            ->assertDontSee('Mensagens internas</a>', false)
            ->assertDontSee('>E-mail</a>', false)
            ->assertDontSee('name="usuario"', false);

        // Mesmo pedindo a aba de e-mail pela URL, o widget continua nas mensagens internas.
        $this->actingAs($usuario)->get(route('mensagens.index', ['embed' => 1, 'aba' => 'email']))
            ->assertOk()
            ->assertDontSee('name="usuario"', false);
    }

    public function test_tela_normal_continua_com_as_duas_abas(): void
    {
        $usuario = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($usuario)->get(route('mensagens.index'))
            ->assertOk()
            ->assertSee('Mensagens internas')
            ->assertSee('E-mail');
    }
}

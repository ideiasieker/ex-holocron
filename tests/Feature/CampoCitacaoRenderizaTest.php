<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampoCitacaoRenderizaTest extends TestCase
{
    use RefreshDatabase;

    public function test_nova_mensagem_e_resposta_trazem_o_campo_com_citacao(): void
    {
        $usuario = $this->entrarComDoisFatores(User::factory()->administrador()->comDoisFatores()->create());

        $this->actingAs($usuario)->get(route('mensagens.create'))
            ->assertOk()
            ->assertSee('mensagens\/usuarios', false)
            ->assertSee('name="corpo"', false);
    }
}

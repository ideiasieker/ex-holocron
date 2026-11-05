<?php

namespace Tests\Feature;

use App\Models\ModeloMensagem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModeloMensagemTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_cria_modelo_com_texto_formatado(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('mensagens.modelos.store'), [
            'nome' => 'Boas-vindas',
            'assunto' => 'Bem-vindo',
            'corpo' => '<div><strong>Olá</strong>, seja bem-vindo.</div>',
            'ativo' => 1,
        ])->assertRedirect(route('mensagens.modelos.index'));

        $this->assertSame('<div><strong>Olá</strong>, seja bem-vindo.</div>', ModeloMensagem::query()->where('nome', 'Boas-vindas')->sole()->corpo);
    }

    public function test_tela_de_edicao_usa_o_editor_trix(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->get(route('mensagens.modelos.create'))
            ->assertOk()
            ->assertSee('<trix-editor', false);
    }

    public function test_usuario_comum_nao_cria_modelo(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->post(route('mensagens.modelos.store'), ['nome' => 'X', 'corpo' => 'Y'])->assertForbidden();
    }
}

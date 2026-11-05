<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CitacaoMensagemTest extends TestCase
{
    use RefreshDatabase;

    public function test_pessoa_citada_recebe_aviso(): void
    {
        $autor = User::factory()->semDoisFatores()->create(['name' => 'Autor Teste']);
        $destinatario = User::factory()->semDoisFatores()->create();
        $citado = User::factory()->semDoisFatores()->create();

        $this->actingAs($autor)->post(route('mensagens.store'), [
            'destinatarios' => [$destinatario->id], 'assunto' => 'Oi', 'corpo' => 'Veja isto @Citado', 'citados' => [$citado->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, $citado->notifications()->where('type', 'App\Notifications\Aviso')->count());
    }

    public function test_busca_de_usuarios_para_citar(): void
    {
        $autor = User::factory()->semDoisFatores()->create();
        User::factory()->semDoisFatores()->create(['name' => 'Zeca Teste']);

        $this->actingAs($autor)->getJson(route('mensagens.usuarios.buscar', ['q' => 'Zeca']))
            ->assertOk()->assertJsonFragment(['name' => 'Zeca Teste']);
    }
}

<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificacaoCaixaTest extends TestCase
{
    use RefreshDatabase;

    private function aviso(User $usuario, string $titulo): string
    {
        $id = (string) Str::uuid();
        $usuario->notifications()->create([
            'id' => $id,
            'type' => 'Teste',
            'data' => ['titulo' => $titulo, 'mensagem' => 'Texto do aviso'],
        ]);

        return $id;
    }

    public function test_arquivar_tira_da_caixa_e_desarquivar_devolve(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $id = $this->aviso($usuario, 'Prazo próximo');

        $this->actingAs($usuario)->get(route('notificacoes.index'))->assertSee('Prazo próximo');

        $this->actingAs($usuario)->post(route('notificacoes.arquivar', $id))->assertRedirect();
        $this->assertNotNull($usuario->notifications()->whereKey($id)->value('arquivada_em'));
        $this->actingAs($usuario)->get(route('notificacoes.index'))->assertDontSee('Prazo próximo');
        $this->actingAs($usuario)->get(route('notificacoes.index', ['aba' => 'arquivadas']))->assertSee('Prazo próximo');

        $this->actingAs($usuario)->post(route('notificacoes.desarquivar', $id))->assertRedirect();
        $this->actingAs($usuario)->get(route('notificacoes.index'))->assertSee('Prazo próximo');
    }

    public function test_ler_e_nao_ler_alteram_so_o_proprio_usuario(): void
    {
        $dono = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $outro = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $id = $this->aviso($dono, 'Publicação');

        $this->actingAs($outro)->post(route('notificacoes.lida', $id))->assertRedirect();
        $this->assertNull($dono->notifications()->whereKey($id)->value('read_at'));

        $this->actingAs($dono)->post(route('notificacoes.lida', $id))->assertRedirect();
        $this->assertNotNull($dono->notifications()->whereKey($id)->value('read_at'));

        $this->actingAs($dono)->post(route('notificacoes.nao_lida', $id))->assertRedirect();
        $this->assertNull($dono->notifications()->whereKey($id)->value('read_at'));
    }
}

<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SinoNotificacoesTest extends TestCase
{
    use RefreshDatabase;

    private function aviso(User $usuario, string $titulo, ?string $url = null, bool $lida = false): string
    {
        $id = (string) Str::uuid();
        $usuario->notifications()->create([
            'id' => $id,
            'type' => 'Teste',
            'data' => ['titulo' => $titulo, 'mensagem' => 'Texto que não aparece no sino', 'url' => $url],
            'read_at' => $lida ? now() : null,
        ]);

        return $id;
    }

    public function test_sino_mostra_so_o_titulo_com_olho_para_quem_tem_link_e_x_para_descartar(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $id = $this->aviso($usuario, 'Prazo próximo', '/prazos');

        $this->actingAs($usuario)->get(route('inicio'))
            ->assertOk()
            ->assertSee('Prazo próximo')
            ->assertSee('href="/prazos" data-lightbox', false)
            ->assertSee(route('notificacoes.arquivar', $id), false)
            ->assertSee(route('notificacoes.lida', $id), false);
    }

    public function test_aviso_sem_link_nao_tem_olho_e_lido_mostra_opcao_de_desmarcar(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $id = $this->aviso($usuario, 'Sem link', null, true);

        $this->actingAs($usuario)->get(route('inicio'))
            ->assertOk()
            ->assertDontSee('aria-label="Ver notificação"', false)
            ->assertSee(route('notificacoes.nao_lida', $id), false);
    }

    public function test_todas_as_nao_lidas_aparecem_no_sino_mesmo_passando_de_oito(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        for ($i = 1; $i <= 10; $i++) {
            $this->aviso($usuario, "Aviso não lido {$i}");
        }

        $resposta = $this->actingAs($usuario)->get(route('inicio'))->assertOk();

        for ($i = 1; $i <= 10; $i++) {
            $resposta->assertSee("Aviso não lido {$i}");
        }
    }

    public function test_titulo_abre_o_conteudo_do_aviso_sem_navegacao_para_a_lista(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $this->aviso($usuario, 'Conteúdo abre aqui');

        $this->actingAs($usuario)->get(route('inicio'))
            ->assertOk()
            ->assertSee('x-text="aviso?.mensagem"', false)
            ->assertSee('Nova notificação')
            ->assertSee('Marcar como lida')
            ->assertSee('text-green-700', false)
            ->assertSee('Descartar')
            ->assertSee('text-red-700', false)
            ->assertSee('Texto que não aparece no sino');
    }

    public function test_descartar_tira_do_sino(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $id = $this->aviso($usuario, 'Para descartar');

        $this->actingAs($usuario)->post(route('notificacoes.arquivar', $id))->assertRedirect();

        $this->actingAs($usuario)->get(route('inicio'))->assertOk()->assertDontSee('Para descartar');
    }
}

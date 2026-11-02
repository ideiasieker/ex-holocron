<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\ContatoEmail;
use App\Models\User;
use App\Services\FichaDoUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsuarioFichaTest extends TestCase
{
    use RefreshDatabase;

    public function test_cadastro_de_usuario_cria_a_ficha_vinculada_com_o_email(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($administrador)->post(route('usuarios.store'), [
            'name' => 'Ana Advogada', 'email' => 'ana@djuricadvocacia.test', 'perfil' => 'advogado',
        ])->assertRedirect();

        $usuario = User::query()->where('email', 'ana@djuricadvocacia.test')->firstOrFail();
        $this->assertNotNull($usuario->contato_id);
        $this->assertSame('Ana Advogada', $usuario->contato->nome);
        $this->assertTrue(ContatoEmail::query()->where('contato_id', $usuario->contato_id)->where('email', 'ana@djuricadvocacia.test')->exists());
    }

    public function test_tela_de_edicao_cria_a_ficha_quando_nao_existe_e_mostra_o_link(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $usuario = User::factory()->semDoisFatores()->create(['contato_id' => null]);

        $this->actingAs($administrador)->get(route('usuarios.edit', $usuario))
            ->assertOk()
            ->assertSee('Abrir ficha');

        $this->assertNotNull($usuario->fresh()->contato_id);
    }

    public function test_garantir_reaproveita_a_ficha_existente(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();
        $primeira = app(FichaDoUsuario::class)->garantir($usuario);

        $segunda = app(FichaDoUsuario::class)->garantir($usuario->fresh());

        $this->assertSame($primeira->id, $segunda->id);
        $this->assertSame(1, Contato::query()->where('nome', $usuario->name)->count());
    }

    public function test_ficha_do_usuario_abre_com_as_abas_de_contato(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $usuario = User::factory()->semDoisFatores()->create();
        $ficha = app(FichaDoUsuario::class)->garantir($usuario);

        $this->actingAs($administrador)->get(route('contatos.edit', $ficha))->assertOk();
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UsuarioEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsuarioEmailComunicacaoTest extends TestCase
{
    use RefreshDatabase;

    private function dadosDoUsuario(User $usuario, array $extra = []): array
    {
        return [
            'name' => $usuario->name,
            'email' => $usuario->email,
            'perfil' => $usuario->perfil->value,
            ...$extra,
        ];
    }

    public function test_administrador_define_o_email_de_comunicacao_do_usuario(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $ana = User::factory()->semDoisFatores()->create(['email' => 'ana@acesso.test']);

        $this->actingAs($admin)
            ->put(route('usuarios.update', $ana), $this->dadosDoUsuario($ana, ['email_comunicacao' => 'Ana@Comunicacao.test']))
            ->assertRedirect(route('usuarios.index'));

        $this->assertSame('ana@comunicacao.test', $ana->fresh()->emailDeComunicacao());
        $this->assertSame('ana@acesso.test', $ana->fresh()->email);
    }

    public function test_administrador_altera_o_email_de_acesso(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $ana = User::factory()->semDoisFatores()->create(['email' => 'ana@antigo.test']);

        $this->actingAs($admin)
            ->put(route('usuarios.update', $ana), $this->dadosDoUsuario($ana, ['email' => 'ana@novo.test']))
            ->assertRedirect(route('usuarios.index'));

        $this->assertSame('ana@novo.test', $ana->fresh()->email);
    }

    public function test_campo_vazio_volta_ao_email_de_acesso(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $ana = User::factory()->semDoisFatores()->create(['email' => 'ana@acesso.test']);
        UsuarioEmail::query()->create(['usuario_id' => $ana->id, 'email' => 'ana@comunicacao.test', 'tipo' => UsuarioEmail::TIPO_COMUNICACAO, 'receber_copia' => false]);

        $this->actingAs($admin)
            ->put(route('usuarios.update', $ana), $this->dadosDoUsuario($ana, ['email_comunicacao' => '']))
            ->assertRedirect(route('usuarios.index'));

        $this->assertSame('ana@acesso.test', $ana->fresh()->emailDeComunicacao());
    }

    public function test_nao_administrador_nao_altera_usuarios(): void
    {
        $advogado = User::factory()->semDoisFatores()->create();
        $ana = User::factory()->semDoisFatores()->create(['email' => 'ana@acesso.test']);

        $this->actingAs($advogado)
            ->put(route('usuarios.update', $ana), $this->dadosDoUsuario($ana, ['email_comunicacao' => 'x@test.test']))
            ->assertForbidden();

        $this->assertSame('ana@acesso.test', $ana->fresh()->emailDeComunicacao());
    }
}

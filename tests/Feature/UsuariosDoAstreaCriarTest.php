<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use App\Services\UsuariosDoAstrea;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsuariosDoAstreaCriarTest extends TestCase
{
    use RefreshDatabase;

    public function test_nao_recria_usuario_removido_com_o_mesmo_email(): void
    {
        User::factory()->semDoisFatores()->create(['email' => 'saiu@exemplo.com.br'])->excluir('Saiu do escritório');

        $novos = [
            'saiu@exemplo.com.br' => ['name' => 'Saiu', 'email' => 'saiu@exemplo.com.br', 'perfil' => Perfil::Advogado, 'ativo' => true],
        ];

        $this->assertSame(0, app(UsuariosDoAstrea::class)->criar($novos, 'Senha-forte-123!'));
        $this->assertSame(1, User::withTrashed()->whereRaw('lower(email) = ?', ['saiu@exemplo.com.br'])->count());
    }

    public function test_nao_tenta_criar_usuario_cujo_email_ja_existe(): void
    {
        User::factory()->semDoisFatores()->create(['email' => 'kathellen@exemplo.com.br']);

        $novos = [
            'kathellen@exemplo.com.br' => ['name' => 'Kathellen', 'email' => 'kathellen@exemplo.com.br', 'perfil' => Perfil::AdvogadoPrincipal, 'ativo' => false],
            'novo@exemplo.com.br' => ['name' => 'Novo', 'email' => 'novo@exemplo.com.br', 'perfil' => Perfil::Advogado, 'ativo' => true],
        ];

        $criados = app(UsuariosDoAstrea::class)->criar($novos, 'Senha-forte-123!');

        $this->assertSame(1, $criados);
        $this->assertDatabaseHas('users', ['email' => 'novo@exemplo.com.br']);
        $this->assertSame(1, User::query()->whereRaw('lower(email) = ?', ['kathellen@exemplo.com.br'])->count());
    }
}

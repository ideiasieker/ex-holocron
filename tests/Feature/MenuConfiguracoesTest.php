<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use App\Support\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuConfiguracoesTest extends TestCase
{
    use RefreshDatabase;

    private function chavesDoMenu(User $usuario): array
    {
        return array_column(Menu::paraUsuario($usuario), 'chave');
    }

    public function test_administrador_ativo_ve_configuracoes_no_menu(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->assertContains('configuracoes', $this->chavesDoMenu($admin));
    }

    public function test_administrador_inativo_nao_ve_configuracoes(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create(['ativo' => false]);

        $this->assertNotContains('configuracoes', $this->chavesDoMenu($admin));
    }

    public function test_advogado_comum_nao_ve_configuracoes(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->assertNotContains('configuracoes', $this->chavesDoMenu($advogado));
    }
}

<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsuariosTabelaTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_em_ordem_alfabetica_com_busca_e_filtros(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create(['name' => 'Administrador Teste', 'email' => 'admin@exemplo.test']);
        User::factory()->semDoisFatores()->create(['name' => 'Zélia Souza', 'email' => 'zelia@exemplo.test', 'perfil' => Perfil::Advogado]);
        User::factory()->semDoisFatores()->create(['name' => 'Ana Lima', 'email' => 'ana@exemplo.test', 'perfil' => Perfil::Estagiario]);

        $this->actingAs($admin)->get(route('usuarios.index'))
            ->assertOk()
            ->assertSeeInOrder(['Administrador Teste', 'Ana Lima', 'Zélia Souza'])
            ->assertSee('Função')->assertSee('2FA');

        $this->actingAs($admin)->get(route('usuarios.index', ['q' => 'ana@']))
            ->assertSee('Ana Lima')->assertDontSee('Zélia Souza');

        $this->actingAs($admin)->get(route('usuarios.index', ['q' => 'Zélia']))
            ->assertSee('Zélia Souza')->assertDontSee('Ana Lima');

        $this->actingAs($admin)->get(route('usuarios.index', ['perfil' => 'estagiario']))
            ->assertSee('Ana Lima')->assertDontSee('Zélia Souza');
    }
}

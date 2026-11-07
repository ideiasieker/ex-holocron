<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use App\Support\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_tem_42_itens_em_7_grupos(): void
    {
        $grupos = Menu::paraUsuario(User::factory()->administrador()->make());

        $this->assertSame(42, Menu::totalDeItens());
        $this->assertSame(
            ['Área de Trabalho', 'Documentos', 'Jurídico', 'Prazos e Audiências', 'Financeiro', 'Relatórios', 'Configurações'],
            array_column($grupos, 'rotulo'),
        );
    }

    public function test_estado_inicial_mostra_entre_14_e_18_linhas(): void
    {
        $grupos = Menu::paraUsuario(User::factory()->administrador()->make());

        // "Início" + uma linha por grupo + os itens dos grupos abertos.
        $linhas = 1 + count($grupos) + array_sum(array_map(
            fn (array $grupo): int => $grupo['estado'] === 'aberto' ? count($grupo['itens']) : 0,
            $grupos,
        ));

        $this->assertGreaterThanOrEqual(14, $linhas);
        $this->assertLessThanOrEqual(18, $linhas);
    }

    public function test_menu_esconde_modulos_restritos_sem_permissao(): void
    {
        $advogado = Menu::paraUsuario(User::factory()->make(['perfil' => Perfil::Advogado]));
        $financeiro = Menu::paraUsuario(User::factory()->make(['perfil' => Perfil::Financeiro]));

        // Financeiro aparece para quem só tem Meus pagamentos (linha própria, todos os usuários).
        $itensFinanceiroAdvogado = collect($advogado)->firstWhere('rotulo', 'Financeiro')['itens'] ?? [];
        $this->assertSame(['Meus pagamentos'], array_column($itensFinanceiroAdvogado, 'rotulo'));
        $this->assertNotContains('Relatórios', array_column($advogado, 'rotulo'));
        $this->assertNotContains('Configurações', array_column($advogado, 'rotulo'));
        $this->assertContains('Documentos', array_column($advogado, 'rotulo'));

        $this->assertContains('Financeiro', array_column($financeiro, 'rotulo'));
        $this->assertNotContains('Configurações', array_column($financeiro, 'rotulo'));
    }

    public function test_relatorios_com_valores_so_para_administrador_e_advogado_principal(): void
    {
        $relatorios = fn (Perfil $perfil): array => array_column(
            collect(Menu::paraUsuario(User::factory()->make(['perfil' => $perfil])))->firstWhere('rotulo', 'Relatórios')['itens'] ?? [],
            'rotulo',
        );

        $this->assertCount(11, $relatorios(Perfil::Administrador));
        $this->assertCount(11, $relatorios(Perfil::AdvogadoPrincipal));
        $this->assertSame([], $relatorios(Perfil::Financeiro));
        $this->assertSame([], $relatorios(Perfil::Advogado));
    }

    public function test_pagina_tem_sidebar_com_menu_e_usuario_na_topbar(): void
    {
        $this->entrarComDoisFatores(User::factory()->administrador()->comDoisFatores()->create(['name' => 'Tomas']));

        $this->get('/')
            ->assertOk()
            ->assertSee('Menu principal')
            ->assertSee('Área de Trabalho')
            ->assertSee('Prazos e Audiências')
            ->assertSee('Livro Caixa')
            ->assertSee(route('usuarios.index'))
            ->assertSee('Administrador')
            ->assertSee('Segurança da conta');
    }

    public function test_item_sem_tela_abre_a_pagina_em_construcao(): void
    {
        $this->entrarComDoisFatores();

        $this->get(route('em-construcao', 'juridico-processos'))
            ->assertOk()
            ->assertSee('Jurídico › Processos')
            ->assertSee('em construção');

        $this->get(route('em-construcao', 'item-que-nao-existe'))->assertNotFound();
    }
}

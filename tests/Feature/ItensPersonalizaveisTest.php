<?php

namespace Tests\Feature;

use App\Models\EscritorioDados;
use App\Models\User;
use App\Support\ItensPersonalizaveis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ItensPersonalizaveisTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return list<string>
     */
    private function marcasNasTelas(): array
    {
        $codigo = collect(File::allFiles(resource_path('views')))
            ->map(fn ($arquivo): string => File::get($arquivo->getPathname()))
            ->implode("\n");

        preg_match_all('/data-personalizavel="([^"]+)"/', $codigo, $encontrados);

        return array_values(array_unique($encontrados[1]));
    }

    public function test_todo_item_cadastrado_existe_numa_tela(): void
    {
        $marcas = $this->marcasNasTelas();

        foreach (array_keys(ItensPersonalizaveis::ITENS) as $chave) {
            $this->assertContains($chave, $marcas, "O item '{$chave}' está cadastrado, mas nenhuma tela o marca com data-personalizavel.");
        }
    }

    public function test_toda_marca_nas_telas_esta_cadastrada(): void
    {
        foreach ($this->marcasNasTelas() as $marca) {
            $this->assertArrayHasKey($marca, ItensPersonalizaveis::ITENS, "A tela marca '{$marca}', mas o item não está cadastrado em ItensPersonalizaveis::ITENS.");
        }
    }

    public function test_administrador_salva_a_cor_por_tema_e_so_ela_vale_nele(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->put(route('configuracoes.aparencia.itens'), [
            'tema' => 'verde-agua',
            'itens' => ['processos.botao_novo' => '#112233'],
        ])->assertRedirect(route('configuracoes.aparencia', ['tema' => 'verde-agua']));

        $css = ItensPersonalizaveis::css('verde-agua');
        $this->assertStringContainsString("html[data-tema='verde-agua'] [data-personalizavel='processos.botao_novo']", $css);
        $this->assertStringContainsString('#112233', $css);
        $this->assertSame('', ItensPersonalizaveis::css('dashboard'));
        $this->assertSame('', ItensPersonalizaveis::css(null));
    }

    public function test_depois_de_salvar_a_tela_volta_ao_mesmo_tema_com_a_cor_marcada(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->put(route('configuracoes.aparencia.itens'), [
            'tema' => 'verde-agua',
            'itens' => ['processos.botao_novo' => '#112233'],
        ])->assertRedirect(route('configuracoes.aparencia', ['tema' => 'verde-agua']));

        $html = $this->actingAs($admin)->get(route('configuracoes.aparencia', ['tema' => 'verde-agua']))->getContent();
        $this->assertMatchesRegularExpression('/id="item-processos\.botao_novo"[^>]*value="#112233"/', $html);
    }

    public function test_hover_e_ativo_so_sao_salvos_com_a_caixa_usar_marcada(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->put(route('configuracoes.aparencia.itens'), [
            'tema' => 'verde-agua',
            'itens' => [
                'inicio.botao_aplicar' => '#112233',
                'inicio.botao_aplicar#hover' => '#445566',
                'inicio.botao_aplicar#ativo' => '#778899',
                'inicio.tarefas#hover' => '#AABBCC',
            ],
            'usar' => ['inicio.botao_aplicar#hover' => '1'],
        ]);

        $salvo = ItensPersonalizaveis::doTema('verde-agua');
        $this->assertSame('#112233', $salvo['inicio.botao_aplicar']);
        $this->assertSame('#445566', $salvo['inicio.botao_aplicar#hover']);
        $this->assertArrayNotHasKey('inicio.botao_aplicar#ativo', $salvo);
        $this->assertArrayNotHasKey('inicio.tarefas#hover', $salvo);

        $css = ItensPersonalizaveis::css('verde-agua');
        $this->assertStringContainsString("[data-personalizavel='inicio.botao_aplicar']:hover { background-color: #445566 !important; }", $css);
    }

    public function test_borda_do_item_gera_a_regra_de_borda(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->put(route('configuracoes.aparencia.itens'), [
            'tema' => 'verde-agua',
            'itens' => ['inicio.tarefas#borda' => '#123456'],
            'usar' => ['inicio.tarefas#borda' => '1'],
        ]);

        $this->assertStringContainsString("[data-personalizavel='inicio.tarefas'] { border: 1px solid #123456 !important; }", ItensPersonalizaveis::css('verde-agua'));
    }

    public function test_formato_antigo_da_cor_dos_itens_vale_para_o_dashboard(): void
    {
        EscritorioDados::atual()->forceFill(['personalizacoes' => ['processos.botao_novo' => '#112233']])->save();

        $this->assertStringContainsString('#112233', ItensPersonalizaveis::css('dashboard'));
        $this->assertSame('', ItensPersonalizaveis::css('verde-agua'));
    }

    public function test_usuario_comum_nao_altera_as_cores_dos_itens(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->put(route('configuracoes.aparencia.itens'), [
            'tema' => 'dashboard',
            'itens' => ['processos.botao_novo' => '#112233'],
        ])->assertForbidden();

        $this->assertSame('', ItensPersonalizaveis::css('dashboard'));
    }
}

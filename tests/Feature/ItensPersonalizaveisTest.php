<?php

namespace Tests\Feature;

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

    public function test_administrador_salva_e_a_cor_vale_so_no_tema_dashboard(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->put(route('configuracoes.aparencia.itens'), [
            'itens' => ['processos.botao_novo' => '#112233'],
        ])->assertRedirect(route('configuracoes.aparencia'));

        $css = ItensPersonalizaveis::css();
        $this->assertStringContainsString("html[data-tema='dashboard'] [data-personalizavel='processos.botao_novo']", $css);
        $this->assertStringContainsString('#112233', $css);
    }

    public function test_usuario_comum_nao_altera_as_cores_dos_itens(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->put(route('configuracoes.aparencia.itens'), [
            'itens' => ['processos.botao_novo' => '#112233'],
        ])->assertForbidden();

        $this->assertSame('', ItensPersonalizaveis::css());
    }
}

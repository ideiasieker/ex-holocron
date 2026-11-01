<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuIconesTest extends TestCase
{
    use RefreshDatabase;

    public function test_todo_item_e_subitem_do_menu_tem_icone_existente(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $componente = file_get_contents(resource_path('views/components/icone.blade.php'));

        foreach (Menu::paraUsuario($admin) as $grupo) {
            $this->assertNotSame('', $grupo['icone'], "Grupo {$grupo['rotulo']} sem ícone");

            foreach ($grupo['itens'] as $item) {
                $this->assertNotSame('', (string) $item['icone'], "Item {$item['rotulo']} sem ícone");

                foreach ($item['filhos'] as $filho) {
                    $this->assertNotSame('', (string) $filho['icone'], "Subitem {$filho['rotulo']} sem ícone");
                }
            }
        }

        foreach (array_unique(Menu::iconesUsados()) as $icone) {
            $this->assertStringContainsString("@case('{$icone}')", $componente, "Ícone '{$icone}' não existe no componente");
        }
    }
}

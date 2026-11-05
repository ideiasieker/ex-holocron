<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Caixa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListaRestauracaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_caixa_excluida_aparece_para_restaurar_e_volta_com_o_mesmo_id(): void
    {
        $admin = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Administrador]);
        $caixa = Caixa::query()->create(['nome' => 'Djuric & Djuric', 'ativo' => true, 'criado_por' => $admin->id]);
        $id = $caixa->id;
        $caixa->excluir('Cadastro de teste');

        // Criar de novo com o mesmo nome é recusado e manda pedir a restauração.
        $this->actingAs($admin)->post(route('configuracoes.listas.store', 'caixas'), ['nome' => 'Djuric & Djuric', 'ativo' => 1])
            ->assertSessionHasErrors(['nome' => '"Djuric & Djuric" já existe, mas foi excluído. Peça a restauração em vez de criar de novo.']);

        $this->actingAs($admin)->get(route('configuracoes.listas.index', 'caixas'))
            ->assertOk()
            ->assertSee('Excluídos')
            ->assertSee('Cadastro de teste');

        $this->actingAs($admin)->post(route('configuracoes.listas.restaurar', ['caixas', $id]))->assertRedirect();

        $restaurada = Caixa::query()->findOrFail($id);
        $this->assertNull($restaurada->deleted_at);
        $this->assertNull($restaurada->motivo_exclusao);
        $this->assertSame(1, Caixa::query()->where('nome', 'Djuric & Djuric')->count());
    }
}

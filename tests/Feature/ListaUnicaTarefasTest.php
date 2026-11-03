<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\ListaTarefa;
use App\Models\User;
use App\Services\Tarefas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListaUnicaTarefasTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_unica_e_sempre_a_mesma(): void
    {
        $primeira = ListaTarefa::unica();
        $segunda = ListaTarefa::unica();

        $this->assertSame('Tarefas da Equipe', $primeira->nome);
        $this->assertSame($primeira->id, $segunda->id);
        $this->assertSame(1, ListaTarefa::withTrashed()->count());
    }

    public function test_nome_de_lista_informado_nao_cria_outra_lista(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $lista = app(Tarefas::class)->listaChamada('Lista nova do advogado', $advogado);

        $this->assertSame(ListaTarefa::unica()->id, $lista->id);
        $this->assertSame(1, ListaTarefa::withTrashed()->count());
    }

    public function test_formulario_de_tarefa_tem_o_titulo_adicionar_tarefa_e_o_seletor_de_etiquetas(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->get(route('tarefas.create'))
            ->assertOk()
            ->assertSee('Adicionar Tarefa')
            ->assertSee('id="form-tarefa"', false)
            ->assertSee('form="form-tarefa"', false);
    }

    public function test_formulario_nao_oferece_criar_lista(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->get(route('tarefas.create'))
            ->assertOk()
            ->assertDontSee('Criar lista nova')
            ->assertDontSee('name="lista_nova"', false);
    }
}

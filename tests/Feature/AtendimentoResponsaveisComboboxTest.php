<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AtendimentoResponsaveisComboboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_formulario_de_novo_atendimento_tem_responsaveis_com_busca_e_opcoes(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create(['name' => 'Ana Administradora']);
        $outro = User::factory()->semDoisFatores()->create(['name' => 'Bruno Advogado']);

        $this->actingAs($administrador)->get(route('atendimentos.create'))
            ->assertOk()
            ->assertSee('role="combobox"', false)
            ->assertSee('Digite para buscar', false)
            ->assertSee('name="responsaveis[]"', false)
            ->assertSee('Ana Administradora')
            ->assertSee('Bruno Advogado')
            ->assertDontSee('type="checkbox" name="responsaveis[]"', false);
    }
}

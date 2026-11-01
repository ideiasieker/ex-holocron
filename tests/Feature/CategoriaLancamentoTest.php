<?php

namespace Tests\Feature;

use App\Models\CategoriaLancamento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoriaLancamentoTest extends TestCase
{
    use RefreshDatabase;

    public function test_categoria_salario_e_oferecida_no_lancamento(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.listas.store', 'categorias-lancamento'), [
            'nome' => 'Salário', 'eh_salario' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertTrue(CategoriaLancamento::query()->where('nome', 'Salário')->firstOrFail()->eh_salario);

        $this->actingAs($admin)->get(route('financeiro.lancamentos.novo'))
            ->assertOk()->assertSee('<option value="Salário"', false);
    }
}

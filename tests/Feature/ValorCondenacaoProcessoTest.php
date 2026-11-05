<?php

namespace Tests\Feature;

use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValorCondenacaoProcessoTest extends TestCase
{
    use RefreshDatabase;

    public function test_valor_da_condenacao_aparece_no_formulario_e_na_ficha(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $processo = Processo::factory()->create(['valor_condenacao' => 1234.5]);

        $this->actingAs($admin)->get(route('processos.edit', $processo))
            ->assertOk()
            ->assertSee('name="valor_condenacao"', false)
            ->assertSee('1.234,50');

        $this->actingAs($admin)->get(route('processos.show', $processo))
            ->assertOk()
            ->assertSee('Valor da condenação');
    }
}

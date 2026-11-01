<?php

namespace Tests\Feature;

use App\Models\Caixa;
use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaixaTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_cria_caixa_e_lancamento_fica_ligado_a_ele(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.listas.store', 'caixas'), ['nome' => 'N - Novos'])->assertSessionHasNoErrors();

        $caixa = Caixa::query()->where('nome', 'N - Novos')->firstOrFail();
        $lancamento = Lancamento::factory()->create(['caixa_id' => $caixa->id]);

        $this->assertTrue($lancamento->fresh()->caixa->is($caixa));
        $this->assertCount(1, $caixa->lancamentos);
    }
}

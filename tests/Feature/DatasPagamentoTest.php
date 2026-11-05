<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DatasPagamento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatasPagamentoTest extends TestCase
{
    use RefreshDatabase;

    public function test_padrao_e_dia_10_dia_15_e_ultimo_dia(): void
    {
        $this->assertSame(['equipe' => 10, 'comissao_1' => 15, 'comissao_2' => 'ultimo'], DatasPagamento::atuais());
    }

    public function test_administrador_altera_as_datas(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->put(route('configuracoes.financeiro.datas'), [
            'equipe' => 5, 'comissao_1' => 20, 'comissao_2' => 'ultimo',
        ])->assertRedirect();

        $this->assertSame(['equipe' => 5, 'comissao_1' => 20, 'comissao_2' => 'ultimo'], DatasPagamento::atuais());
    }

    public function test_dia_invalido_e_recusado(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->put(route('configuracoes.financeiro.datas'), [
            'equipe' => 40, 'comissao_1' => 15, 'comissao_2' => 'ultimo',
        ])->assertSessionHasErrors('equipe');
    }
}

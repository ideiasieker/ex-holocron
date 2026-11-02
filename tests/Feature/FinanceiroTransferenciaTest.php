<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Caixa;
use App\Models\TransferenciaCaixa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceiroTransferenciaTest extends TestCase
{
    use RefreshDatabase;

    private function caixas(): array
    {
        return [
            Caixa::query()->create(['nome' => 'Escritório', 'ativo' => true]),
            Caixa::query()->create(['nome' => 'Felipe', 'ativo' => true]),
        ];
    }

    public function test_financeiro_solicita_e_fica_pendente(): void
    {
        [$origem, $destino] = $this->caixas();
        $financeiro = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Financeiro]);

        $this->actingAs($financeiro)->post(route('financeiro.transferencias.store'), [
            'caixa_origem_id' => $origem->id, 'caixa_destino_id' => $destino->id, 'valor' => 500, 'data' => '2026-11-02', 'descricao' => 'Reforço',
        ])->assertRedirect();

        $this->assertDatabaseHas('transferencias_caixa', ['situacao' => TransferenciaCaixa::PENDENTE, 'valor' => 500]);
    }

    public function test_so_o_administrador_aprova(): void
    {
        [$origem, $destino] = $this->caixas();
        $solicitante = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Financeiro]);
        $transferencia = TransferenciaCaixa::query()->create([
            'caixa_origem_id' => $origem->id, 'caixa_destino_id' => $destino->id, 'valor' => 500, 'data' => '2026-11-02',
            'descricao' => 'Reforço', 'situacao' => TransferenciaCaixa::PENDENTE, 'solicitado_por' => $solicitante->id,
        ]);

        $this->actingAs($solicitante)->post(route('financeiro.transferencias.aprovar', $transferencia))->assertForbidden();

        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $this->actingAs($admin)->post(route('financeiro.transferencias.aprovar', $transferencia))->assertRedirect();

        $this->assertSame(TransferenciaCaixa::APROVADA, $transferencia->fresh()->situacao);
        $this->assertSame($admin->id, $transferencia->fresh()->decidido_por);
    }

    public function test_pagina_de_transferencias_lista_pendentes_para_o_administrador(): void
    {
        [$origem, $destino] = $this->caixas();
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        TransferenciaCaixa::query()->create([
            'caixa_origem_id' => $origem->id, 'caixa_destino_id' => $destino->id, 'valor' => 500, 'data' => '2026-11-02',
            'descricao' => 'Reforço para julho', 'situacao' => TransferenciaCaixa::PENDENTE, 'solicitado_por' => $admin->id,
        ]);

        $this->actingAs($admin)->get(route('financeiro.transferencias.index'))
            ->assertOk()
            ->assertSee('Reforço para julho')
            ->assertSee('Aprovar');
    }
}

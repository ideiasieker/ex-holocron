<?php

namespace Tests\Feature;

use App\Enums\TipoProcesso;
use App\Models\Area;
use App\Models\Contato;
use App\Models\Lancamento;
use App\Models\User;
use App\Services\FluxoJuridico;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HonorarioExitoTest extends TestCase
{
    use RefreshDatabase;

    public function test_mandado_gera_honorario_de_exito_uma_vez_com_percentual_fixo(): void
    {
        $this->seed(QualificacoesSeeder::class);
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $cliente = Contato::factory()->create();
        $processo = app(FluxoJuridico::class)->abrirProcesso($cliente, [
            'tipo' => TipoProcesso::Extrajudicial,
            'area_id' => Area::factory()->create()->id,
            'objeto' => 'Ação de teste.',
        ], [$admin->id => ['papel' => 'Responsável']]);

        $dados = ['percentual_exito' => 20, 'valor_executado' => 10000, 'mandado_pagamento_em' => '2026-11-10'];

        $this->actingAs($admin)->put(route('processos.exito.update', $processo), $dados)->assertRedirect();

        $exitos = Lancamento::query()->where('idempotency_key', "exito-processo-{$processo->id}")->get();
        $this->assertCount(1, $exitos);
        $this->assertSame('2000.00', (string) $exitos->first()->valor);
        $this->assertSame('2026-11-10', $exitos->first()->data_vencimento->toDateString());

        // Mesmo percentual: atualiza sem duplicar.
        $this->actingAs($admin)->put(route('processos.exito.update', $processo), $dados)->assertRedirect();
        $this->assertCount(1, Lancamento::query()->where('idempotency_key', "exito-processo-{$processo->id}")->get());

        // Percentual não muda depois do lançamento gerado.
        $this->actingAs($admin)->put(route('processos.exito.update', $processo), [...$dados, 'percentual_exito' => 30])
            ->assertSessionHasErrors('percentual_exito');
    }
}

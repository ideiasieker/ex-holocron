<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\Contrato;
use App\Models\Lancamento;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContratoTelasTest extends TestCase
{
    use RefreshDatabase;

    public function test_cadastra_contrato_e_registra_assinatura_pela_tela(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $contato = Contato::factory()->create();
        $processo = Processo::factory()->create();

        $this->actingAs($admin)->post(route('contratos.store'), [
            'contato_id' => $contato->id, 'tipo' => 'contrato', 'valor_inicial' => 1000,
            'valor_parcela' => 500, 'quantidade_parcelas' => 2, 'processos' => [$processo->id],
        ])->assertRedirect(route('contratos.create', ['contrato' => Contrato::query()->sole()->id]));

        $contrato = Contrato::query()->sole();
        $this->actingAs($admin)->post(route('contratos.assinar', $contrato), ['data_assinatura' => '2026-11-05'])->assertRedirect();

        $this->assertSame(Contrato::ASSINADO, $contrato->fresh()->situacao);
        $this->assertCount(3, Lancamento::query()->where('contrato_id', $contrato->id)->get());
    }

    public function test_contrato_sem_processo_e_aceito(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $contato = Contato::factory()->create();

        $this->actingAs($admin)->post(route('contratos.store'), [
            'contato_id' => $contato->id, 'tipo' => 'procuracao',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Contrato::query()->count());
    }
}

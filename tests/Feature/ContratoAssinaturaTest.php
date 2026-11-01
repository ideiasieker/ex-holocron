<?php

namespace Tests\Feature;

use App\Enums\TipoLancamento;
use App\Models\Contato;
use App\Models\Contrato;
use App\Models\Lancamento;
use App\Models\Processo;
use App\Models\User;
use App\Services\Contratos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ContratoAssinaturaTest extends TestCase
{
    use RefreshDatabase;

    public function test_assinatura_gera_inicial_e_parcelas_sem_duplicar(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $contato = Contato::factory()->create();
        $processo = Processo::factory()->create();

        $contrato = Contrato::query()->create([
            'contato_id' => $contato->id, 'tipo' => 'contrato', 'valor_inicial' => 1000,
            'valor_parcela' => 500, 'quantidade_parcelas' => 3,
        ]);
        $contrato->processos()->attach($processo->id);

        app(Contratos::class)->registrarAssinatura($contrato, Carbon::parse('2026-11-05'), $admin);
        app(Contratos::class)->registrarAssinatura($contrato->fresh(), Carbon::parse('2026-11-05'), $admin);

        $lancamentos = Lancamento::query()->where('contrato_id', $contrato->id)->orderBy('data_vencimento')->get();
        $this->assertCount(4, $lancamentos);
        $this->assertSame(TipoLancamento::Receita, $lancamentos[0]->tipo);
        $this->assertSame('2026-11-05', $lancamentos[0]->data_vencimento->toDateString());
        $this->assertSame(['2026-12-05', '2027-01-05', '2027-02-05'], $lancamentos->skip(1)->map(fn ($l) => $l->data_vencimento->toDateString())->values()->all());
        $this->assertSame(Contrato::ASSINADO, $contrato->fresh()->situacao);
    }
}

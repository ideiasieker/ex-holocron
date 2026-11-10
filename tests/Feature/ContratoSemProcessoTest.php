<?php

namespace Tests\Feature;

use App\Enums\SituacaoLancamento;
use App\Enums\TipoLancamento;
use App\Models\Atendimento;
use App\Models\AtendimentoProposta;
use App\Models\Contato;
use App\Models\Contrato;
use App\Models\Lancamento;
use App\Models\Processo;
use App\Models\User;
use App\Services\Contratos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ContratoSemProcessoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->administrador()->semDoisFatores()->create();
    }

    public function test_contrato_pode_ser_cadastrado_sem_processo_e_guarda_o_atendimento(): void
    {
        $contato = Contato::factory()->create();
        $atendimento = Atendimento::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('contratos.store'), [
                'contato_id' => $contato->id,
                'atendimento_id' => $atendimento->id,
                'tipo' => 'contrato',
                'valor_inicial' => 1000,
            ])
            ->assertSessionHasNoErrors();

        $contrato = Contrato::query()->sole();
        $this->assertSame($atendimento->id, $contrato->atendimento_id);
        $this->assertCount(0, $contrato->processos);
    }

    public function test_tela_preenche_com_a_ultima_proposta_do_atendimento(): void
    {
        $atendimento = Atendimento::factory()->create();
        $atendimento->contatos()->attach(Contato::factory()->create(['nome' => 'Cliente Teste'])->id, ['principal' => true]);
        AtendimentoProposta::query()->create([
            'atendimento_id' => $atendimento->id, 'versao' => 1, 'tipo_honorario' => 'inicial', 'valor' => 3000,
        ]);

        $this->actingAs($this->admin)
            ->get(route('contratos.create', ['atendimento' => $atendimento->id]))
            ->assertOk()
            ->assertSee("valorInicial: '3000.00'", false);
    }

    public function test_vincular_processo_atualiza_so_os_lancamentos_pendentes(): void
    {
        $contrato = Contrato::query()->create([
            'contato_id' => Contato::factory()->create()->id, 'tipo' => 'contrato', 'valor_inicial' => 1000,
            'valor_parcela' => 500, 'quantidade_parcelas' => 1,
        ]);
        app(Contratos::class)->registrarAssinatura($contrato, Carbon::parse('2026-11-05'), $this->admin);
        $pago = Lancamento::query()->where('contrato_id', $contrato->id)->first();
        $pago->forceFill(['situacao' => SituacaoLancamento::Pago])->save();
        $processo = Processo::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('contratos.processos.vincular', $contrato), ['processo' => $processo->numero_cnj])
            ->assertSessionHasNoErrors();

        $this->assertTrue($contrato->fresh()->processos->contains($processo));
        $this->assertNull($pago->fresh()->processo_id);
        $this->assertSame(1, Lancamento::query()->where('contrato_id', $contrato->id)->where('processo_id', $processo->id)->count());
    }

    public function test_assinatura_sem_processo_lanca_no_financeiro_ligado_ao_cliente(): void
    {
        $contato = Contato::factory()->create();
        $contrato = Contrato::query()->create([
            'contato_id' => $contato->id, 'tipo' => 'contrato', 'valor_inicial' => 1000,
            'valor_parcela' => 500, 'quantidade_parcelas' => 2,
        ]);

        app(Contratos::class)->registrarAssinatura($contrato, Carbon::parse('2026-11-05'), $this->admin);

        $lancamentos = Lancamento::query()->where('contrato_id', $contrato->id)->get();
        $this->assertCount(3, $lancamentos);
        $this->assertTrue($lancamentos->every(fn (Lancamento $lancamento): bool => $lancamento->processo_id === null && $lancamento->contato_id === $contato->id));
        $this->assertSame(TipoLancamento::Receita, $lancamentos->first()->tipo);
    }
}

<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\TipoLancamento;
use App\Models\Caixa;
use App\Models\CategoriaLancamento;
use App\Models\RegraRetencao;
use App\Models\TransferenciaCaixa;
use App\Models\User;
use App\Services\Financeiro;
use App\Services\RegrasRetencao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RetencaoLancamentoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Caixa $origem;

    private Caixa $destino;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Administrador]);
        $this->origem = Caixa::query()->create(['nome' => 'Caixa Principal', 'ativo' => true, 'criado_por' => $this->admin->id]);
        $this->destino = Caixa::query()->create(['nome' => 'Impostos', 'ativo' => true, 'criado_por' => $this->admin->id]);
        app(RegrasRetencao::class)->criar([
            'nome' => 'Retenção 10%', 'percentual' => 10, 'excluir_salarios' => true,
            'caixa_destino_id' => $this->destino->id, 'vigencia_inicio' => '2026-01-01',
        ], $this->admin);
    }

    private function lancar(array $dados): void
    {
        app(Financeiro::class)->lancar([
            'tipo' => TipoLancamento::Receita, 'descricao' => 'Honorários do mês', 'valor' => 1000,
            'data_competencia' => '2026-11-05', 'caixa_id' => $this->origem->id, ...$dados,
        ], $this->admin);
    }

    public function test_receita_em_qualquer_caixa_retem_o_percentual_e_transfere_aprovado(): void
    {
        $this->lancar([]);

        $transferencia = TransferenciaCaixa::query()->sole();
        $this->assertSame($this->origem->id, $transferencia->caixa_origem_id);
        $this->assertSame($this->destino->id, $transferencia->caixa_destino_id);
        $this->assertSame('100.00', number_format((float) $transferencia->valor, 2, '.', ''));
        $this->assertSame(TransferenciaCaixa::APROVADA, $transferencia->situacao);
        $this->assertNotNull($transferencia->lancamento_retencao_id);
    }

    public function test_receita_no_proprio_caixa_de_destino_nao_retem(): void
    {
        $this->lancar(['caixa_id' => $this->destino->id]);

        $this->assertSame(0, TransferenciaCaixa::query()->count());
    }

    public function test_salario_fica_fora_da_retencao(): void
    {
        CategoriaLancamento::query()->create(['nome' => 'Salários', 'eh_salario' => true, 'ativo' => true, 'criado_por' => $this->admin->id]);

        $this->lancar(['categoria' => 'Salários']);

        $this->assertSame(0, TransferenciaCaixa::query()->count());
    }

    public function test_regra_so_vale_dentro_da_vigencia_e_despesa_nao_entra(): void
    {
        RegraRetencao::query()->update(['vigencia_inicio' => '2026-12-01']);
        $this->lancar([]);
        $this->assertSame(0, TransferenciaCaixa::query()->count());

        RegraRetencao::query()->update(['vigencia_inicio' => '2026-01-01']);
        $this->lancar(['tipo' => TipoLancamento::Despesa]);
        $this->assertSame(0, TransferenciaCaixa::query()->count());
    }

    public function test_mudar_o_percentual_nao_altera_retencoes_ja_feitas(): void
    {
        $this->lancar([]);
        RegraRetencao::query()->update(['percentual' => 20]);

        $this->assertSame('100.00', number_format((float) TransferenciaCaixa::query()->sole()->valor, 2, '.', ''));
    }
}

class RetencaoTelaTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_cria_e_ve_a_regra_na_tela(): void
    {
        $admin = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Administrador]);
        $caixa = Caixa::query()->create(['nome' => 'Impostos', 'ativo' => true, 'criado_por' => $admin->id]);

        $this->actingAs($admin)->post(route('financeiro.retencoes.store'), [
            'nome' => 'Retenção de teste', 'percentual' => '5', 'caixa_destino_id' => $caixa->id,
            'vigencia_inicio' => '2026-11-01', 'excluir_salarios' => '1',
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->get(route('configuracoes.financeiro.index'))
            ->assertOk()
            ->assertSee('Retenção de teste');
        $this->assertSame(1, RegraRetencao::query()->count());
    }
}

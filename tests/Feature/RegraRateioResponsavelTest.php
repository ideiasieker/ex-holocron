<?php

namespace Tests\Feature;

use App\Enums\EscopoRegraRateio;
use App\Enums\Perfil;
use App\Enums\TipoBeneficiario;
use App\Enums\TipoLancamento;
use App\Exceptions\RateioInvalidoException;
use App\Models\Lancamento;
use App\Models\Processo;
use App\Models\RegraRateio;
use App\Models\User;
use App\Notifications\Aviso;
use App\Services\Financeiro;
use App\Services\RegrasRateio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegraRateioResponsavelTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    private User $socio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->administrador = User::factory()->administrador()->create();
        $this->socio = User::factory()->create(['perfil' => Perfil::Advogado]);
    }

    /**
     * Regra 50% para o responsável do processo e 50% para um sócio fixo: uma única regra vale para qualquer advogado.
     */
    private function regraComResponsavel(): RegraRateio
    {
        return app(RegrasRateio::class)->criar(
            ['nome' => 'Repasse 50/50', 'escopo' => EscopoRegraRateio::Global, 'vigencia_inicio' => '2026-01-01'],
            [
                ['beneficiario_tipo' => TipoBeneficiario::Responsavel, 'percentual' => 50],
                ['beneficiario_tipo' => TipoBeneficiario::Usuario, 'beneficiario_id' => $this->socio->id, 'percentual' => 50],
            ],
            $this->administrador,
        );
    }

    private function honorarioDoProcesso(RegraRateio $regra, Processo $processo, float $valor): Lancamento
    {
        $processo->update(['regra_rateio_id' => $regra->id]);

        return app(Financeiro::class)->lancar([
            'tipo' => TipoLancamento::Receita,
            'honorario' => true,
            'descricao' => 'Honorários iniciais',
            'valor' => $valor,
            'data_competencia' => today()->toDateString(),
            'processo_id' => $processo->id,
        ], $this->administrador);
    }

    public function test_responsavel_unico_recebe_a_parte_sem_usuario_fixo_na_regra(): void
    {
        $ana = User::factory()->create(['perfil' => Perfil::Advogado]);
        $processo = Processo::factory()->create();
        $processo->responsaveis()->attach($ana->id);

        $lancamento = $this->honorarioDoProcesso($this->regraComResponsavel(), $processo, 1000);

        $linhas = $lancamento->rateio()->orderBy('id')->get();
        $this->assertSame(2, $linhas->count());
        $this->assertSame(TipoBeneficiario::Usuario, $linhas[0]->beneficiario_tipo);
        $this->assertSame($ana->id, $linhas[0]->beneficiario_id);
        $this->assertSame('500.00', $linhas[0]->valor_aplicado);
        $this->assertSame($this->socio->id, $linhas[1]->beneficiario_id);
    }

    public function test_dois_responsaveis_dividem_a_parte_e_o_centavo_vai_para_o_primeiro(): void
    {
        $ana = User::factory()->create(['perfil' => Perfil::Advogado]);
        $bruno = User::factory()->create(['perfil' => Perfil::Advogado]);
        $processo = Processo::factory()->create();
        $processo->responsaveis()->attach([$ana->id, $bruno->id]);

        $lancamento = $this->honorarioDoProcesso($this->regraComResponsavel(), $processo, 1000.01);

        $responsaveis = $lancamento->rateio()->where('beneficiario_tipo', TipoBeneficiario::Usuario)->whereIn('beneficiario_id', [$ana->id, $bruno->id])->orderBy('id')->get();
        $this->assertSame(['250.01', '250.00'], $responsaveis->pluck('valor_aplicado')->all());
        $this->assertSame('1000.01', number_format((float) $lancamento->rateio()->sum('valor_aplicado'), 2, '.', ''));
    }

    public function test_sem_responsavel_a_parte_fica_pendente_e_o_administrador_e_avisado(): void
    {
        Notification::fake();
        $processo = Processo::factory()->create();

        $lancamento = $this->honorarioDoProcesso($this->regraComResponsavel(), $processo, 1000);

        $pendente = $lancamento->rateio()->where('beneficiario_tipo', TipoBeneficiario::Responsavel)->sole();
        $this->assertNull($pendente->beneficiario_id);
        $this->assertSame('500.00', $pendente->valor_aplicado);
        Notification::assertSentTo($this->administrador, Aviso::class);
    }

    public function test_regra_nao_aceita_duas_linhas_de_responsavel(): void
    {
        $this->expectException(RateioInvalidoException::class);

        app(RegrasRateio::class)->criar(
            ['nome' => 'Duplicada', 'escopo' => EscopoRegraRateio::Global, 'vigencia_inicio' => '2026-01-01'],
            [
                ['beneficiario_tipo' => TipoBeneficiario::Responsavel, 'percentual' => 50],
                ['beneficiario_tipo' => TipoBeneficiario::Responsavel, 'percentual' => 50],
            ],
            $this->administrador,
        );
    }

    public function test_garantia_mensal_nao_se_aplica_ao_responsavel(): void
    {
        $this->expectException(RateioInvalidoException::class);

        app(RegrasRateio::class)->criar(
            ['nome' => 'Com garantia', 'escopo' => EscopoRegraRateio::Global, 'vigencia_inicio' => '2026-01-01'],
            [
                ['beneficiario_tipo' => TipoBeneficiario::Responsavel, 'percentual' => 50, 'piso_mensal' => 2000, 'caixa_piso_id' => null],
                ['beneficiario_tipo' => TipoBeneficiario::Usuario, 'beneficiario_id' => $this->socio->id, 'percentual' => 50],
            ],
            $this->administrador,
        );
    }
}

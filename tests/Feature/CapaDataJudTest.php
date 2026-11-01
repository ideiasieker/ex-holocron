<?php

namespace Tests\Feature;

use App\Enums\InstanciaProcesso;
use App\Enums\Perfil;
use App\Models\Area;
use App\Models\Processo;
use App\Models\User;
use App\Services\CapaDataJud;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CapaDataJudTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    private User $principal;

    private User $advogado;

    private Processo $processo;

    /** Dados como vêm do DataJud (campos ainda sem confirmação em chamada real). */
    private function fonte(array $extra = []): array
    {
        return [
            'tribunal' => 'TJRJ',
            'grau' => 'G1',
            'classe' => ['codigo' => 7, 'nome' => 'Procedimento Comum Cível'],
            'orgaoJulgador' => ['codigo' => 1, 'nome' => 'Vara Exemplo'],
            'assuntos' => [['codigo' => 10, 'nome' => 'Dano moral']],
            'valorCausa' => 1500.5,
            'dataAjuizamento' => '2024-01-15T10:30:00.000Z',
            ...$extra,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->administrador = User::factory()->administrador()->semDoisFatores()->create();
        $this->principal = User::factory()->semDoisFatores()->create(['perfil' => Perfil::AdvogadoPrincipal]);
        $this->advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->processo = Processo::factory()->create([
            'numero_cnj' => '00012347220248190001', 'tribunal' => null, 'orgao_julgador' => null, 'instancia' => null,
            'classe_id' => null, 'tipo_acao' => null, 'assunto' => null, 'valor_causa' => null, 'data_distribuicao' => null,
        ]);
    }

    public function test_campo_vazio_e_preenchido_sem_pendencia(): void
    {
        app(CapaDataJud::class)->aplicar($this->processo, $this->fonte());

        $processo = $this->processo->fresh();
        $this->assertSame('TJRJ', $processo->tribunal);
        $this->assertSame('Vara Exemplo', $processo->orgao_julgador);
        $this->assertSame(InstanciaProcesso::PrimeiroGrau, $processo->instancia);
        $this->assertSame('Dano moral', $processo->assunto);
        $this->assertSame('2024-01-15', $processo->data_distribuicao->toDateString());
        $this->assertSame('Procedimento Comum Cível', $processo->classe->nome);
        $this->assertCount(0, CapaDataJud::pendentes($this->processo));
    }

    public function test_area_nunca_e_alterada_pelo_datajud(): void
    {
        $area = Area::factory()->create();
        $this->processo->update(['area_id' => $area->id]);

        app(CapaDataJud::class)->aplicar($this->processo, $this->fonte());

        $this->assertSame($area->id, $this->processo->fresh()->area_id);
    }

    public function test_valor_diferente_vira_pendencia_e_nao_muda_o_processo(): void
    {
        $this->processo->update(['tribunal' => 'TJSP']);

        app(CapaDataJud::class)->aplicar($this->processo, $this->fonte());
        app(CapaDataJud::class)->aplicar($this->processo, $this->fonte());

        $this->assertSame('TJSP', $this->processo->fresh()->tribunal);
        $pendencias = fn (User $usuario): int => $usuario->notifications()->where('data->tipo', CapaDataJud::TIPO_PENDENCIA)->count();
        $this->assertSame(1, $pendencias($this->administrador));
        $this->assertSame(1, $pendencias($this->principal));
        $this->assertSame(0, $pendencias($this->advogado));
    }

    public function test_aprovar_troca_o_valor_e_recusar_mantem(): void
    {
        $this->processo->update(['tribunal' => 'TJSP']);
        app(CapaDataJud::class)->aplicar($this->processo, $this->fonte());

        $pendencia = $this->administrador->notifications()->where('data->tipo', CapaDataJud::TIPO_PENDENCIA)->sole();
        $this->actingAs($this->administrador)
            ->post(route('processos.datajud.pendencia', [$this->processo, $pendencia->id]), ['acao' => 'aprovar'])
            ->assertRedirect();

        $this->assertSame('TJRJ', $this->processo->fresh()->tribunal);
        $this->assertNotNull($pendencia->fresh()->read_at);
    }

    public function test_recusar_mantem_o_valor_atual(): void
    {
        $this->processo->update(['tribunal' => 'TJSP']);
        app(CapaDataJud::class)->aplicar($this->processo, $this->fonte());

        $pendencia = $this->administrador->notifications()->where('data->tipo', CapaDataJud::TIPO_PENDENCIA)->sole();
        $this->actingAs($this->principal)
            ->post(route('processos.datajud.pendencia', [$this->processo, $pendencia->id]), ['acao' => 'recusar'])
            ->assertRedirect();

        $this->assertSame('TJSP', $this->processo->fresh()->tribunal);
        $this->assertNotNull($pendencia->fresh()->read_at);
    }

    public function test_advogado_comum_nao_decide_a_pendencia(): void
    {
        $this->processo->update(['tribunal' => 'TJSP']);
        app(CapaDataJud::class)->aplicar($this->processo, $this->fonte());

        $pendencia = $this->administrador->notifications()->where('data->tipo', CapaDataJud::TIPO_PENDENCIA)->sole();
        $this->actingAs($this->advogado)
            ->post(route('processos.datajud.pendencia', [$this->processo, $pendencia->id]), ['acao' => 'aprovar'])
            ->assertForbidden();

        $this->assertSame('TJSP', $this->processo->fresh()->tribunal);
    }
}

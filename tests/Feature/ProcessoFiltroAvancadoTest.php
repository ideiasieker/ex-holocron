<?php

namespace Tests\Feature;

use App\Enums\InstanciaProcesso;
use App\Enums\Perfil;
use App\Models\Andamento;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcessoFiltroAvancadoTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->administrador = User::factory()->administrador()->semDoisFatores()->create();
    }

    public function test_grau_supremo_filtra_so_os_processos_do_supremo(): void
    {
        $supremo = Processo::factory()->create(['instancia' => InstanciaProcesso::Supremo]);
        $primeiro = Processo::factory()->create(['instancia' => InstanciaProcesso::PrimeiroGrau]);

        $this->actingAs($this->administrador)
            ->get(route('processos.index', ['grau' => 'supremo']))
            ->assertSee(route('processos.show', $supremo))
            ->assertDontSee(route('processos.show', $primeiro));
    }

    public function test_sem_movimentacao_mostra_processos_sem_andamento(): void
    {
        $semAndamento = Processo::factory()->create();
        $comAndamento = Processo::factory()->create();
        Andamento::factory()->create(['processo_id' => $comAndamento->id, 'data' => now()]);

        $this->actingAs($this->administrador)
            ->get(route('processos.index', ['mov_tipo' => 'sem_movimentacao']))
            ->assertSee(route('processos.show', $semAndamento))
            ->assertDontSee(route('processos.show', $comAndamento));
    }

    public function test_ultima_movimentacao_no_periodo_de_7_dias(): void
    {
        $recente = Processo::factory()->create();
        $antiga = Processo::factory()->create();
        Andamento::factory()->create(['processo_id' => $recente->id, 'data' => now()->subDays(2)]);
        Andamento::factory()->create(['processo_id' => $antiga->id, 'data' => now()->subDays(40)]);
        Processo::query()->whereKey($antiga->id)->update(['created_at' => now()->subDays(60), 'updated_at' => now()->subDays(60)]);

        $this->actingAs($this->administrador)
            ->get(route('processos.index', ['mov_tipo' => 'ultima_movimentacao', 'mov_de' => now()->subDays(7)->toDateString()]))
            ->assertSee(route('processos.show', $recente))
            ->assertDontSee(route('processos.show', $antiga));
    }

    public function test_busca_por_responsavel_pelo_nome(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado, 'name' => 'Ana Rocha']);
        $outro = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado, 'name' => 'Bruno Lima']);
        $dela = Processo::factory()->create();
        $dele = Processo::factory()->create();
        $dela->responsaveis()->attach($advogado->id);
        $dele->responsaveis()->attach($outro->id);

        $this->actingAs($this->administrador)
            ->get(route('processos.index', ['buscar_por' => 'responsavel', 'buscar_termo' => 'Ana']))
            ->assertSee(route('processos.show', $dela))
            ->assertDontSee(route('processos.show', $dele));
    }

    public function test_painel_avancado_mostra_movimentacao_periodo_busca_grau_e_importantes(): void
    {
        $this->actingAs($this->administrador)->get(route('processos.index'))
            ->assertOk()
            ->assertSee('Última movimentação')
            ->assertSee('Data')
            ->assertSee('Responsável')
            ->assertSee('Grau do processo')
            ->assertSee('Só processos importantes')->assertSee('Aplicar');
    }
}

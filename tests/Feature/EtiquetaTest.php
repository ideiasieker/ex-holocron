<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\PrioridadeTarefa;
use App\Enums\TipoProcesso;
use App\Models\Area;
use App\Models\Contato;
use App\Models\Etiqueta;
use App\Models\Evento;
use App\Models\ListaTarefa;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\FluxoJuridico;
use App\Services\Prazos;
use App\Services\Tarefas;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Etiquetas em eventos, tarefas e processos, com filtro na Agenda e nas
 * listas (decisão do administrador em 31/10/2026).
 */
class EtiquetaTest extends TestCase
{
    use RefreshDatabase;

    private User $advogado;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-04 09:00:00');
        $this->seed(QualificacoesSeeder::class);
        $this->advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_etiqueta_nova_no_formulario_e_filtro_nas_listas_e_na_agenda(): void
    {
        $lista = ListaTarefa::query()->create(['nome' => 'Geral']);

        $this->actingAs($this->advogado)->post(route('tarefas.store'), [
            'descricao' => 'Revisar contrato', 'data' => '2026-11-05', 'lista_id' => $lista->id, 'prioridade' => 'media',
            'vinculo_tipo' => 'nenhum', 'responsaveis' => [$this->advogado->id], 'etiquetas_novas' => 'Urgente cliente, Bancário',
        ])->assertSessionHasNoErrors();

        $tarefa = Tarefa::query()->sole();
        // Tarefa designada também recebe a etiqueta automática "Recebida".
        $this->assertSame(['Bancário', 'Recebida', 'Urgente cliente'], $tarefa->etiquetas->pluck('nome')->all());
        $bancario = Etiqueta::query()->where('nome', 'Bancário')->sole();

        // Escolher a existente: não duplica.
        $this->actingAs($this->advogado)->post(route('eventos.store'), [
            'titulo' => 'Reunião no banco', 'inicio' => '2026-11-05T10:00', 'vinculo_tipo' => 'nenhum',
            'responsaveis' => [$this->advogado->id], 'etiquetas' => [$bancario->id], 'etiquetas_novas' => 'bancario',
        ])->assertSessionHasNoErrors();
        $this->assertSame(3, Etiqueta::query()->count());
        $this->assertTrue(Evento::query()->sole()->etiquetas->first()->is($bancario));

        // Prazo herda a etiqueta do processo.
        $processo = app(FluxoJuridico::class)->abrirProcesso(Contato::factory()->create(), ['tipo' => TipoProcesso::Extrajudicial, 'area_id' => Area::factory()->create()->id]);
        $processo->etiquetas()->attach($bancario->id);
        app(Prazos::class)->criar(['processo_id' => $processo->id, 'descricao' => 'Réplica', 'tipo' => 'legal', 'data_inicio' => '2026-11-01', 'dias' => 5,
            'tipo_contagem' => 'dias_uteis', 'data_fim' => '2026-11-06', 'responsavel_id' => $this->advogado->id], $this->advogado);
        app(Tarefas::class)->criar(['descricao' => 'Sem etiqueta', 'data' => '2026-11-05', 'lista_id' => $lista->id, 'prioridade' => PrioridadeTarefa::Baixa], [$this->advogado->id], $this->advogado);

        $agenda = $this->actingAs($this->advogado)->get(route('agenda.index', ['modo' => 'semana', 'etiqueta' => $bancario->id]));
        $agenda->assertOk()->assertSee('Revisar contrato')->assertSee('Reunião no banco')->assertSee('Prazo: Réplica')->assertDontSee('Sem etiqueta');

        $this->actingAs($this->advogado)->get(route('tarefas.index', ['etiqueta' => $bancario->id]))->assertSee('Revisar contrato')->assertDontSee('Sem etiqueta');
        $this->actingAs($this->advogado)->get(route('processos.index', ['etiqueta' => $bancario->id]))->assertSee(route('processos.show', $processo));
    }

    public function test_etiqueta_excluida_nao_volta_pelo_formulario(): void
    {
        $etiqueta = Etiqueta::query()->create(['nome' => 'Antiga']);
        $etiqueta->excluir('Não usamos mais');

        $this->actingAs($this->advogado)->post(route('eventos.store'), [
            'titulo' => 'Evento', 'inicio' => '2026-11-05T10:00', 'vinculo_tipo' => 'nenhum',
            'responsaveis' => [$this->advogado->id], 'etiquetas_novas' => 'antiga',
        ])->assertSessionHasErrors('etiquetas_novas');

        $this->assertSame(0, Evento::query()->count());
    }
}

<?php

namespace Tests\Feature;

use App\Models\Evento;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FiltroCriadoPorTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    private User $ana;

    private User $bruno;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-04 10:00', 'America/Sao_Paulo'));
        $this->administrador = User::factory()->administrador()->semDoisFatores()->create();
        $this->ana = User::factory()->semDoisFatores()->create(['name' => 'Ana Teste']);
        $this->bruno = User::factory()->semDoisFatores()->create(['name' => 'Bruno Teste']);
    }

    public function test_lista_de_processos_filtra_por_quem_criou(): void
    {
        $daAna = Processo::factory()->create(['criado_por' => $this->ana->id]);
        $doBruno = Processo::factory()->create(['criado_por' => $this->bruno->id]);

        $this->actingAs($this->administrador)->get(route('processos.index', ['criado_por' => $this->ana->id, 'pessoas_aplicado' => 1, 'pessoas' => [$this->ana->id, $this->bruno->id]]))
            ->assertSee(route('processos.show', $daAna))
            ->assertDontSee(route('processos.show', $doBruno));
    }

    public function test_agenda_aceita_o_filtro_de_quem_criou_e_mostra_o_seletor(): void
    {
        $this->actingAs($this->administrador)
            ->get(route('agenda.index', ['modo' => 'lista', 'criado_por' => $this->ana->id, 'pessoas_aplicado' => 1, 'pessoas' => [$this->ana->id, $this->bruno->id]]))
            ->assertOk()
            ->assertSee('name="criado_por"', false)
            ->assertSee('Ana Teste');
    }

    public function test_agenda_mostra_so_eventos_de_quem_criou(): void
    {
        Evento::create(['titulo' => 'Reuniao da Ana', 'inicio' => now()->addDay()->setTime(10, 0), 'criado_por' => $this->ana->id])->responsaveis()->sync([$this->ana->id]);
        Evento::create(['titulo' => 'Reuniao do Bruno', 'inicio' => now()->addDay()->setTime(11, 0), 'criado_por' => $this->bruno->id])->responsaveis()->sync([$this->bruno->id]);

        $this->actingAs($this->administrador)
            ->get(route('agenda.index', ['modo' => 'lista', 'de' => now()->addDay()->toDateString(), 'criado_por' => $this->ana->id, 'pessoas_aplicado' => 1, 'pessoas' => [$this->ana->id, $this->bruno->id]]))
            ->assertSee('Reuniao da Ana')
            ->assertDontSee('Reuniao do Bruno');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }
}

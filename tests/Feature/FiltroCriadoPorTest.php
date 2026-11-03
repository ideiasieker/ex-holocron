<?php

namespace Tests\Feature;

use App\Models\Caso;
use App\Models\Evento;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $this->administrador = User::factory()->administrador()->semDoisFatores()->create();
        $this->ana = User::factory()->semDoisFatores()->create(['name' => 'Ana Teste']);
        $this->bruno = User::factory()->semDoisFatores()->create(['name' => 'Bruno Teste']);
    }

    public function test_lista_de_processos_filtra_por_quem_criou(): void
    {
        $daAna = Processo::factory()->create(['criado_por' => $this->ana->id]);
        $doBruno = Processo::factory()->create(['criado_por' => $this->bruno->id]);

        $this->actingAs($this->administrador)->get(route('processos.index', ['criado_por' => $this->ana->id]))
            ->assertSee(route('processos.show', $daAna))
            ->assertDontSee(route('processos.show', $doBruno));
    }

    public function test_lista_de_casos_filtra_por_quem_criou(): void
    {
        $daAna = Caso::factory()->create(['criado_por' => $this->ana->id]);
        $doBruno = Caso::factory()->create(['criado_por' => $this->bruno->id]);

        $this->actingAs($this->administrador)->get(route('casos.index', ['criado_por' => $this->bruno->id]))
            ->assertSee(route('casos.show', $doBruno))
            ->assertDontSee(route('casos.show', $daAna));
    }

    public function test_agenda_aceita_o_filtro_de_quem_criou_e_mostra_o_seletor(): void
    {
        $this->actingAs($this->administrador)
            ->get(route('agenda.index', ['modo' => 'lista', 'criado_por' => $this->ana->id]))
            ->assertOk()
            ->assertSee('name="criado_por"', false)
            ->assertSee('Ana Teste');
    }

    public function test_agenda_mostra_so_eventos_de_quem_criou(): void
    {
        Evento::create(['titulo' => 'Reuniao da Ana', 'inicio' => now()->addDay()->setTime(10, 0), 'criado_por' => $this->ana->id]);
        Evento::create(['titulo' => 'Reuniao do Bruno', 'inicio' => now()->addDay()->setTime(11, 0), 'criado_por' => $this->bruno->id]);

        $this->actingAs($this->administrador)
            ->get(route('agenda.index', ['modo' => 'lista', 'de' => now()->addDay()->toDateString(), 'pessoa' => '', 'criado_por' => $this->ana->id]))
            ->assertSee('Reuniao da Ana')
            ->assertDontSee('Reuniao do Bruno');
    }
}

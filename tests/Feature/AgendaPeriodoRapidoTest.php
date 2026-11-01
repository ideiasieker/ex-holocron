<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AgendaPeriodoRapidoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-05 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_periodos_rapidos_da_lista_calculam_o_intervalo(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->get(route('agenda.index', ['modo' => 'lista', 'periodo_rapido' => 'ontem']))
            ->assertOk()->assertSee('Ontem · 04/11/2026');

        $this->actingAs($advogado)->get(route('agenda.index', ['modo' => 'lista', 'periodo_rapido' => 'ultimos_7_dias']))
            ->assertOk()->assertSee('Últimos 7 dias · 30/10/2026 a 05/11/2026');

        $this->actingAs($advogado)->get(route('agenda.index', ['modo' => 'lista', 'periodo_rapido' => 'proximo_mes']))
            ->assertOk()->assertSee('Próximo mês · 01/12/2026 a 31/12/2026');

        $this->actingAs($advogado)->get(route('agenda.index', ['modo' => 'lista', 'periodo_rapido' => 'proxima_semana']))
            ->assertOk()->assertSee('Próxima semana · 09/11/2026 a 15/11/2026');
    }

    public function test_semana_mostra_grade_de_horarios_com_dia_inteiro(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $evento = Evento::create(['titulo' => 'Reunião da semana', 'inicio' => '2026-11-05 14:30:00']);
        $evento->responsaveis()->sync([$advogado->id]);

        $this->actingAs($advogado)->get(route('agenda.index', ['modo' => 'semana', 'data' => '2026-11-05']))
            ->assertOk()->assertSee('>23:30<', false)->assertSee('Reunião da semana');
    }
}

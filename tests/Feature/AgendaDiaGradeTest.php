<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgendaDiaGradeTest extends TestCase
{
    use RefreshDatabase;

    public function test_dia_mostra_grade_de_0000_a_2330_com_o_evento_no_horario(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $evento = Evento::create(['titulo' => 'Audiência de teste', 'inicio' => '2026-11-05 09:30:00']);
        $evento->responsaveis()->sync([$advogado->id]);

        $resposta = $this->actingAs($advogado)->get(route('agenda.index', ['modo' => 'dia', 'data' => '2026-11-05']));

        $resposta->assertOk()
            ->assertSee('>00:00<', false)
            ->assertSee('>23:30<', false)
            ->assertSee('Audiência de teste');
        $this->assertSame(48, substr_count($resposta->getContent(), 'font-mono text-base text-texto-secundario'));
    }
}

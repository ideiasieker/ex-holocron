<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Processo;
use App\Models\Timesheet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TimesheetTest extends TestCase
{
    use RefreshDatabase;

    public function test_lanca_horas_inicia_e_para_o_cronometro(): void
    {
        Queue::fake();
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $processo = Processo::factory()->create();

        $this->actingAs($usuario)->post(route('timesheet.store'), ['atividade' => 'Petição inicial', 'processo_id' => $processo->id, 'dia' => today()->format('Y-m-d'), 'inicio' => '08:00', 'fim' => '09:30'])
            ->assertSessionHasNoErrors();
        $this->assertSame(90, Timesheet::query()->firstOrFail()->minutos);

        // Sem processo nem caso: recusado (especificação 7.5).
        $this->actingAs($usuario)->post(route('timesheet.store'), ['atividade' => 'Solta', 'dia' => today()->format('Y-m-d'), 'inicio' => '10:00', 'fim' => '11:00'])
            ->assertSessionHasErrors('atividade');

        $this->actingAs($usuario)->post(route('cronometro.iniciar'), ['atividade' => 'Audiência', 'processo_id' => $processo->id])->assertSessionHasNoErrors();
        $this->actingAs($usuario)->post(route('cronometro.iniciar'), ['atividade' => 'Outra', 'processo_id' => $processo->id])->assertSessionHasErrors('atividade');
        $this->actingAs($usuario)->post(route('cronometro.parar'))->assertRedirect();

        $this->actingAs($usuario)->get(route('timesheet.index'))->assertOk()->assertSee('Petição inicial')->assertSee('1h30');
    }

    public function test_cada_um_exclui_so_as_proprias_horas_e_todos_veem(): void
    {
        Queue::fake();
        $dono = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $outro = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Estagiario]);
        $registro = Timesheet::create(['usuario_id' => $dono->id, 'processo_id' => Processo::factory()->create()->id, 'atividade' => 'Pesquisa', 'iniciado_em' => now()->subHour(), 'encerrado_em' => now(), 'minutos' => 60]);

        $this->actingAs($outro)->get(route('timesheet.index', ['usuario' => $dono->id]))->assertOk()->assertSee('Pesquisa')->assertDontSee('Lançar horas');
        $this->actingAs($outro)->delete(route('timesheet.destroy', $registro))->assertForbidden();
        $this->actingAs($dono)->delete(route('timesheet.destroy', $registro))->assertRedirect();
        $this->assertSoftDeleted($registro);
    }
}

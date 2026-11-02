<?php

namespace Tests\Feature;

use App\Models\Timesheet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InicioAtividadesTest extends TestCase
{
    use RefreshDatabase;

    private function lancamento(User $usuario, string $atividade, int $minutos): void
    {
        Timesheet::query()->create([
            'usuario_id' => $usuario->id, 'atividade' => $atividade, 'minutos' => $minutos,
            'iniciado_em' => now()->startOfWeek()->addHour(), 'encerrado_em' => now()->startOfWeek()->addHours(2),
        ]);
    }

    public function test_por_padrao_mostra_so_as_atividades_do_proprio_usuario(): void
    {
        $eu = User::factory()->semDoisFatores()->create();
        $outro = User::factory()->semDoisFatores()->create();
        $this->lancamento($eu, 'Minha reunião', 60);
        $this->lancamento($outro, 'Reunião da colega', 120);

        $this->actingAs($eu)->get(route('inicio'))
            ->assertOk()
            ->assertSee('Minha reunião')
            ->assertDontSee('Reunião da colega');
    }

    public function test_do_escritorio_mostra_todos_e_filtra_por_usuario(): void
    {
        $eu = User::factory()->semDoisFatores()->create();
        $outro = User::factory()->semDoisFatores()->create(['name' => 'Colega Teste']);
        $this->lancamento($eu, 'Minha reunião', 60);
        $this->lancamento($outro, 'Reunião da colega', 120);

        $this->actingAs($eu)->get(route('inicio', ['atividades' => 'todos']))
            ->assertOk()
            ->assertSee('Reunião da colega')
            ->assertSee('Minha reunião');

        $this->actingAs($eu)->get(route('inicio', ['atividades' => 'todos', 'atividades_usuario' => $outro->id]))
            ->assertOk()
            ->assertSee('Reunião da colega')
            ->assertDontSee('Minha reunião');
    }

    public function test_total_da_semana_soma_os_minutos(): void
    {
        $eu = User::factory()->semDoisFatores()->create();
        $this->lancamento($eu, 'Um', 90);
        $this->lancamento($eu, 'Dois', 45);

        $this->actingAs($eu)->get(route('inicio'))->assertSee('2h15');
    }
}

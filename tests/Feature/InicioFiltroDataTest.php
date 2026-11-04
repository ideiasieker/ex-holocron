<?php

namespace Tests\Feature;

use App\Enums\SituacaoTarefa;
use App\Models\Tarefa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InicioFiltroDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_filtro_hoje_mostra_so_tarefas_de_hoje(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();
        $this->tarefaDe($usuario, 'Tarefa de hoje', today());
        $this->tarefaDe($usuario, 'Tarefa distante', today()->addDays(30));

        $this->actingAs($usuario)->get(route('inicio', $this->filtro($usuario, ['periodo_modo' => 'hoje'])))
            ->assertOk()
            ->assertSee('Tarefa de hoje')
            ->assertSee('>1</span> de <span class="text-[1.25rem] font-bold text-titulo">1</span> tarefas', false)
            ->assertDontSee('Tarefa distante');
    }

    public function test_definir_periodo_usa_de_e_ate_inclusive(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();
        $this->tarefaDe($usuario, 'Tarefa no periodo', today()->addDays(20));
        $this->tarefaDe($usuario, 'Tarefa fora do periodo', today()->addDays(40));

        $this->actingAs($usuario)->get(route('inicio', $this->filtro($usuario, [
            'periodo_modo' => 'periodo',
            'de' => today()->addDays(20)->toDateString(),
            'ate' => today()->addDays(20)->toDateString(),
        ])))
            ->assertOk()
            ->assertSee('Tarefa no periodo')
            ->assertDontSee('Tarefa fora do periodo');
    }

    public function test_periodo_com_ate_antes_de_de_volta_para_todas_as_datas(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();
        $this->tarefaDe($usuario, 'Tarefa distante', today()->addDays(30));

        $this->actingAs($usuario)->get(route('inicio', $this->filtro($usuario, [
            'periodo_modo' => 'periodo',
            'de' => today()->addDays(10)->toDateString(),
            'ate' => today()->toDateString(),
        ])))
            ->assertOk()
            ->assertSee('Tarefa distante');
    }

    public function test_filtro_tem_status_e_data_com_as_opcoes(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->get(route('inicio'))
            ->assertOk()
            ->assertSee('Status:')
            ->assertSee('Data: Todas as datas')
            ->assertSee('Definir período')
            ->assertSee('Esta semana');
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function filtro(User $usuario, array $extra): array
    {
        return [
            'filtrado' => 1,
            'responsavel' => [$usuario->id],
            'situacao' => ['pendente'],
            ...$extra,
        ];
    }

    private function tarefaDe(User $responsavel, string $descricao, \DateTimeInterface $data): Tarefa
    {
        $tarefa = Tarefa::factory()->create(['descricao' => $descricao, 'situacao' => SituacaoTarefa::Pendente, 'data' => $data]);
        $tarefa->responsaveis()->attach($responsavel);

        return $tarefa;
    }
}

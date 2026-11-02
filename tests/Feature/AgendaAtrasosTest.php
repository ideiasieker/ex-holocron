<?php

namespace Tests\Feature;

use App\Enums\SituacaoTarefa;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\Agenda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgendaAtrasosTest extends TestCase
{
    use RefreshDatabase;

    public function test_painel_de_atrasos_conta_so_tarefas_em_aberto_com_data_passada(): void
    {
        $usuario = User::factory()->administrador()->semDoisFatores()->create();
        $pendente = Tarefa::factory()->create(['situacao' => SituacaoTarefa::Pendente, 'data' => today()->subDays(3)]);
        $pendente->responsaveis()->attach($usuario->id);
        $feita = Tarefa::factory()->create(['situacao' => SituacaoTarefa::Feita, 'data' => today()->subDays(3)]);
        $feita->responsaveis()->attach($usuario->id);
        $noPrazo = Tarefa::factory()->create(['situacao' => SituacaoTarefa::Pendente, 'data' => today()->addDay()]);
        $noPrazo->responsaveis()->attach($usuario->id);

        $atrasados = app(Agenda::class)->atrasados($usuario, ['tarefa'], [$usuario->id]);

        $this->assertCount(1, $atrasados);
        $this->assertSame('Atrasada', $atrasados->first()['alerta']);
    }
}

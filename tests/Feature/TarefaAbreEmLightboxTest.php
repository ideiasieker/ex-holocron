<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\PrioridadeTarefa;
use App\Models\ListaTarefa;
use App\Models\User;
use App\Services\Tarefas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TarefaAbreEmLightboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_clicar_numa_tarefa_na_lista_abre_a_ficha_no_lightbox(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $lista = ListaTarefa::query()->create(['nome' => 'Petições']);
        $tarefa = app(Tarefas::class)->criar([
            'descricao' => 'Redigir contestação',
            'data' => today()->addDays(3)->toDateString(),
            'lista_id' => $lista->id,
            'prioridade' => PrioridadeTarefa::Alta,
        ], [$usuario->id], $usuario);

        $this->actingAs($usuario)->get(route('tarefas.index'))
            ->assertOk()
            ->assertSee('data-lightbox href="'.route('tarefas.show', $tarefa).'"', false);

        $this->actingAs($usuario)->get(route('tarefas.show', [$tarefa, 'embed' => 1]))
            ->assertOk()
            ->assertSee('Redigir contestação')
            ->assertDontSee('aria-label="Menu principal"', false);
    }
}

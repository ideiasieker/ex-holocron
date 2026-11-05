<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\ListaTarefa;
use App\Models\Processo;
use App\Models\Qualificacao;
use App\Models\Tarefa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuscaPorClienteCompletaTest extends TestCase
{
    use RefreshDatabase;

    public function test_aba_por_cliente_mostra_as_tarefas_do_processo_do_cliente(): void
    {
        $admin = $this->entrarComDoisFatores(User::factory()->administrador()->comDoisFatores()->create());
        $cliente = Contato::factory()->create(['nome' => 'Cliente Visao Completa']);
        $processo = Processo::factory()->create(['tipo_acao' => 'Ação de teste', 'objeto' => 'Objeto do teste']);
        $processo->vincularContato($cliente, Qualificacao::query()->firstOrCreate(['nome' => 'Cliente'], ['representa_cliente' => true, 'parte_contraria' => false, 'ativo' => true]), null, true);
        Tarefa::query()->create([
            'descricao' => 'Tarefa da visão completa', 'data' => '2026-11-10', 'processo_id' => $processo->id,
            'lista_id' => ListaTarefa::query()->create(['nome' => 'Geral'])->id,
            'situacao' => 'pendente', 'prioridade' => 'media', 'criado_por' => $admin->id,
        ]);

        $this->get(route('busca.resultados', ['q' => 'Visao Completa', 'aba' => 'clientes']))
            ->assertOk()
            ->assertSee('Cliente Visao Completa')
            ->assertSee('Tarefas')
            ->assertSee('Tarefa da visão completa');
    }
}

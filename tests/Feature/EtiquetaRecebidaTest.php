<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Etiqueta;
use App\Models\ListaTarefa;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\Tarefas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EtiquetaRecebidaTest extends TestCase
{
    use RefreshDatabase;

    private User $advogado;

    private User $estagiario;

    private User $principal;

    private ListaTarefa $lista;

    protected function setUp(): void
    {
        parent::setUp();
        $this->advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $this->estagiario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Estagiario]);
        $this->principal = User::factory()->semDoisFatores()->create(['perfil' => Perfil::AdvogadoPrincipal]);
        $this->lista = ListaTarefa::query()->create(['nome' => 'Geral']);
    }

    private function tarefaDesignada(): Tarefa
    {
        return app(Tarefas::class)->criar([
            'descricao' => 'Protocolar contestação',
            'data' => now()->addDays(3)->toDateString(), 'prioridade' => 'media', 'lista_id' => $this->lista->id,
        ], [$this->advogado->id], $this->advogado);
    }

    public function test_tarefa_designada_recebe_a_etiqueta_recebida_preta(): void
    {
        $tarefa = $this->tarefaDesignada();

        $recebida = Etiqueta::query()->sole();
        $this->assertSame('Recebida', $recebida->nome);
        $this->assertSame('#000000', $recebida->cor);
        $this->assertTrue($tarefa->etiquetas->contains($recebida));
    }

    public function test_quem_nao_e_principal_nao_remove_a_recebida(): void
    {
        $tarefa = $this->tarefaDesignada();
        $recebida = Etiqueta::recebida();

        $this->actingAs($this->advogado)->put(route('tarefas.update', $tarefa), [
            'descricao' => 'Protocolar contestação', 'data' => now()->addDays(3)->toDateString(), 'prioridade' => 'media', 'lista_id' => $this->lista->id, 'vinculo_tipo' => 'nenhum', 'responsaveis' => [$this->advogado->id], 'etiquetas' => [],
        ]);

        $this->assertTrue($tarefa->fresh()->etiquetas->contains($recebida));
    }

    public function test_advogado_principal_pode_remover_a_recebida(): void
    {
        $tarefa = $this->tarefaDesignada();
        $recebida = Etiqueta::recebida();

        $this->actingAs($this->principal)->put(route('tarefas.update', $tarefa), [
            'descricao' => 'Protocolar contestação', 'data' => now()->addDays(3)->toDateString(), 'prioridade' => 'media', 'lista_id' => $this->lista->id, 'vinculo_tipo' => 'nenhum', 'responsaveis' => [$this->advogado->id], 'etiquetas' => [],
        ]);

        $this->assertFalse($tarefa->fresh()->etiquetas->contains($recebida));
    }

    public function test_etiqueta_recebida_nao_aparece_fora_de_tarefas(): void
    {
        $recebida = Etiqueta::recebida();

        $this->assertSame(['tarefa'], $recebida->mostrar_em);
    }
}

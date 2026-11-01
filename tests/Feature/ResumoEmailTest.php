<?php

namespace Tests\Feature;

use App\Models\Audiencia;
use App\Models\Publicacao;
use App\Models\User;
use App\Notifications\Aviso;
use App\Support\ResumoEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResumoEmailTest extends TestCase
{
    use RefreshDatabase;

    private function tarefaDesignada(User $usuario, string $titulo): void
    {
        $usuario->notify(new Aviso('tarefa_designada', $titulo, 'Você foi designado.'));
    }

    public function test_fim_do_dia_traz_agenda_de_amanha_e_tarefas_mas_nao_publicacoes(): void
    {
        $ana = User::factory()->semDoisFatores()->create();
        Audiencia::factory()->create(['data_hora' => now()->addDay()->setTime(9, 0)])->responsaveis()->attach($ana->id);
        Publicacao::factory()->create(['coletado_em' => now()]);
        $this->tarefaDesignada($ana, 'Revisar petição');

        $secoes = ResumoEmail::secoes($ana, ResumoEmail::FIM_DO_DIA);
        $titulos = array_column($secoes, 'titulo');

        $this->assertContains('Audiências de amanhã', $titulos);
        $this->assertContains('Tarefas designadas', $titulos);
        $this->assertNotContains('Publicações do dia', $titulos);
    }

    public function test_manha_traz_publicacoes_do_dia_e_tarefas_ainda_nao_enviadas(): void
    {
        $ana = User::factory()->semDoisFatores()->create();
        Publicacao::factory()->create(['coletado_em' => now()]);
        $this->tarefaDesignada($ana, 'Tarefa da noite');

        $secoes = ResumoEmail::secoes($ana, ResumoEmail::MANHA);
        $titulos = array_column($secoes, 'titulo');

        $this->assertContains('Publicações do dia', $titulos);
        $this->assertContains('Tarefas designadas', $titulos);
    }

    public function test_tarefa_enviada_nao_volta_no_proximo_resumo(): void
    {
        $ana = User::factory()->semDoisFatores()->create();
        $this->tarefaDesignada($ana, 'Tarefa única');

        ResumoEmail::marcarTarefasEnviadas($ana);

        $this->assertSame([], ResumoEmail::secoes($ana, ResumoEmail::MANHA));
    }
}

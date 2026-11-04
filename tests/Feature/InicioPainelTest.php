<?php

namespace Tests\Feature;

use App\Enums\SituacaoTarefa;
use App\Models\Tarefa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InicioPainelTest extends TestCase
{
    use RefreshDatabase;

    public function test_inicio_mostra_as_tres_colunas_sem_kpis(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->get(route('inicio'))
            ->assertOk()
            ->assertSee('TAREFAS')
            ->assertSee('Agenda dos próximos 7 dias')
            ->assertSee('Notificações');
    }

    public function test_inicio_nao_tem_saudacao_nem_personalizacao(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['name' => 'Tomas Teste']);

        $this->actingAs($usuario)->get(route('inicio'))
            ->assertOk()
            ->assertDontSee('Olá, Tomas Teste.')
            ->assertDontSee('Personalizar tela inicial')
            ->assertDontSee('Área de Trabalho</h1>', false);
    }

    public function test_tarefas_abertas_sao_as_do_proprio_usuario(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();
        $outro = User::factory()->semDoisFatores()->create();

        $minha = Tarefa::factory()->create(['descricao' => 'Minha tarefa aberta', 'situacao' => SituacaoTarefa::Pendente]);
        $minha->responsaveis()->attach($usuario);

        $dela = Tarefa::factory()->create(['descricao' => 'Tarefa de outro', 'situacao' => SituacaoTarefa::Pendente]);
        $dela->responsaveis()->attach($outro);

        $this->actingAs($usuario)->get(route('inicio'))
            ->assertOk()
            ->assertSee('Minha tarefa aberta')
            ->assertDontSee('Tarefa de outro');
    }

    public function test_mensagens_flutuante_aparece_nas_telas_normais(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->get(route('inicio'))
            ->assertOk()
            ->assertSee('aria-label="Abrir mensagens"', false)
            ->assertSee(route('mensagens.index', ['embed' => 1]), false);
    }

    public function test_filtro_de_situacao_combina_varias_escolhas(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();
        $this->tarefaDe($usuario, 'Tarefa pendente futura', SituacaoTarefa::Pendente, today()->addDays(30));
        $this->tarefaDe($usuario, 'Tarefa feita', SituacaoTarefa::Feita, today()->addDays(30));
        $this->tarefaDe($usuario, 'Tarefa concluida', SituacaoTarefa::Concluida, today()->addDays(30));

        $this->actingAs($usuario)->get(route('inicio', ['filtrado' => 1, 'situacao' => ['feita', 'concluida']]))
            ->assertOk()
            ->assertSee('Tarefa feita')
            ->assertSee('Tarefa concluida')
            ->assertDontSee('Tarefa pendente futura');
    }

    public function test_situacao_atrasada_pega_so_pendentes_com_data_passada(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();
        $this->tarefaDe($usuario, 'Tarefa vencida', SituacaoTarefa::Pendente, today()->subDay());
        $this->tarefaDe($usuario, 'Tarefa no prazo', SituacaoTarefa::Pendente, today()->addDays(30));

        $this->actingAs($usuario)->get(route('inicio', ['filtrado' => 1, 'situacao' => ['atrasada']]))
            ->assertOk()
            ->assertSee('Tarefa vencida')
            ->assertDontSee('Tarefa no prazo');
    }

    public function test_filtro_de_responsavel_mostra_as_tarefas_do_escolhido(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();
        $outro = User::factory()->semDoisFatores()->create();
        $this->tarefaDe($outro, 'Tarefa do colega', SituacaoTarefa::Pendente, today()->addDays(30));
        $this->tarefaDe($usuario, 'Minha tarefa', SituacaoTarefa::Pendente, today()->addDays(30));

        $this->actingAs($usuario)->get(route('inicio', ['filtrado' => 1, 'responsavel' => [$outro->id]]))
            ->assertOk()
            ->assertSee('Tarefa do colega')
            ->assertDontSee('Minha tarefa');
    }

    public function test_sem_situacao_marcada_mostra_todas(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();
        $this->tarefaDe($usuario, 'Tarefa concluida', SituacaoTarefa::Concluida, today()->addDays(30));

        $this->actingAs($usuario)->get(route('inicio', ['filtrado' => 1]))
            ->assertOk()
            ->assertSee('Tarefa concluida');
    }

    private function tarefaDe(User $responsavel, string $descricao, SituacaoTarefa $situacao, $data): Tarefa
    {
        $tarefa = Tarefa::factory()->create(['descricao' => $descricao, 'situacao' => $situacao, 'data' => $data]);
        $tarefa->responsaveis()->attach($responsavel);

        return $tarefa;
    }

    public function test_modo_embed_mostra_so_o_conteudo_sem_menu_nem_widget(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->get(route('mensagens.index', ['embed' => 1]))
            ->assertOk()
            ->assertDontSee('aria-label="Menu principal"', false)
            ->assertDontSee('aria-label="Abrir mensagens"', false);
    }
}

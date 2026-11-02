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

    public function test_inicio_mostra_tres_kpis_clicaveis_e_as_tres_colunas(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->get(route('inicio'))
            ->assertOk()
            ->assertSee('href="'.route('tarefas.index').'"', false)
            ->assertSee('href="'.route('publicacoes.index').'"', false)
            ->assertSee('href="'.route('prazos-audiencias.index').'"', false)
            ->assertSee('Tarefas abertas')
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

    public function test_modo_embed_mostra_so_o_conteudo_sem_menu_nem_widget(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->get(route('mensagens.index', ['embed' => 1]))
            ->assertOk()
            ->assertDontSee('aria-label="Menu principal"', false)
            ->assertDontSee('aria-label="Abrir mensagens"', false);
    }
}

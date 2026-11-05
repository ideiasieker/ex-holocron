<?php

namespace Tests\Feature;

use App\Enums\Perfil;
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
            ->assertSee('Tarefas')
            ->assertSee('Movimentação processual')
            ->assertSee('aria-labelledby="titulo-indicadores"', false)
            ->assertSee('Agenda')
            ->assertDontSee('Agenda dos próximos 7 dias');
    }

    public function test_indicadores_contam_tarefas_por_status_no_dia_escolhido(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();
        $this->tarefaDe($usuario, 'Tarefa em aberto', SituacaoTarefa::Pendente, today());
        $this->tarefaDe($usuario, 'Tarefa feita', SituacaoTarefa::Feita, today());
        $this->tarefaDe($usuario, 'Tarefa de outro dia', SituacaoTarefa::Pendente, today()->addDays(30));

        $resposta = $this->actingAs($usuario)->get(route('inicio', ['indicadores_modo' => 'dia', 'indicadores_data' => today()->format('Y-m-d')]))
            ->assertOk();

        $tarefas = collect($resposta->viewData('indicadores')['linhas'])->firstWhere('tipo', 'tarefa');
        $this->assertSame(['concluido' => 1, 'atrasado' => 0, 'a_concluir' => 1], $tarefas['contagens']);
        $this->assertSame(2, $tarefas['total']);
    }

    public function test_indicadores_navegam_para_o_dia_anterior_e_nao_mostram_seletor_para_quem_nao_e_gestor(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($usuario)->get(route('inicio', ['indicadores_modo' => 'dia', 'indicadores_data' => today()->format('Y-m-d')]))
            ->assertOk()
            ->assertSee('indicadores_data='.today()->subDay()->format('Y-m-d'), false)
            ->assertDontSee('escopo-indicadores', false)
            ->assertDontSee('indicadores_usuario=escritorio', false);
    }

    public function test_administrador_escolhe_escritorio_no_seletor_de_indicadores(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->get(route('inicio'))
            ->assertOk()
            ->assertSee('escopo-indicadores', false)
            ->assertSee('indicadores_usuario=escritorio', false);
    }

    public function test_agenda_agrupa_os_itens_por_dia(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();
        $this->tarefaDe($usuario, 'Tarefa de amanhã', SituacaoTarefa::Pendente, today()->addDay());
        $this->tarefaDe($usuario, 'Tarefa de hoje', SituacaoTarefa::Pendente, today());

        $this->actingAs($usuario)->get(route('inicio', ['indicadores_modo' => 'semana', 'indicadores_data' => today()->format('Y-m-d')]))
            ->assertOk()
            ->assertSee('Tarefa: Tarefa de amanhã')
            ->assertSee(today()->addDay()->format('d/m'))
            ->assertSee('Hoje');
    }

    public function test_escritorio_mostra_tarefas_de_outros_usuarios_e_meus_dados_nao(): void
    {
        $usuario = User::factory()->administrador()->semDoisFatores()->create();
        $outro = User::factory()->semDoisFatores()->create();
        $this->tarefaDe($usuario, 'Minha', SituacaoTarefa::Pendente, today());
        $this->tarefaDe($outro, 'Do colega', SituacaoTarefa::Pendente, today());

        $pessoal = $this->actingAs($usuario)->get(route('inicio', ['indicadores_modo' => 'dia', 'indicadores_data' => today()->format('Y-m-d')]))->viewData('indicadores');
        $resposta = $this->actingAs($usuario)->get(route('inicio', ['indicadores_modo' => 'dia', 'indicadores_data' => today()->format('Y-m-d'), 'indicadores_usuario' => 'escritorio']));
        $escritorio = $resposta->viewData('indicadores');

        $this->assertSame(1, collect($pessoal['linhas'])->firstWhere('tipo', 'tarefa')['total']);
        $this->assertSame(2, collect($escritorio['linhas'])->firstWhere('tipo', 'tarefa')['total']);

        // O escopo do escritório muda só o gráfico: a agenda continua com os itens do próprio usuário.
        $this->assertSame(['Tarefa: Minha'], collect($resposta->viewData('agenda')['itens'])->pluck('titulo')->all());
    }

    public function test_agenda_tem_periodo_proprio_e_padrao_mensal_sem_afetar_o_grafico(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();
        $this->tarefaDe($usuario, 'Tarefa de amanhã', SituacaoTarefa::Pendente, today()->addDay());

        // Mudar a agenda para o dia de hoje não mexe no período do gráfico.
        $resposta = $this->actingAs($usuario)->get(route('inicio', ['agenda_modo' => 'dia', 'agenda_data' => today()->format('Y-m-d')]));
        $this->assertSame([], collect($resposta->viewData('agenda')['itens'])->pluck('titulo')->all());
        $this->assertSame('semana', $resposta->viewData('indicadores')['modo']);

        // Sem parâmetro, a agenda abre de hoje até mais 7 dias.
        $padrao = $this->actingAs($usuario)->get(route('inicio'));
        $this->assertSame('proximos', $padrao->viewData('agenda')['modo']);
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

        $this->actingAs($usuario)->get(route('inicio', ['filtrado' => 1, 'responsavel' => [$usuario->id], 'situacao' => ['feita', 'concluida']]))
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

        $this->actingAs($usuario)->get(route('inicio', ['filtrado' => 1, 'responsavel' => [$usuario->id], 'situacao' => ['atrasada']]))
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

        $this->actingAs($usuario)->get(route('inicio', ['filtrado' => 1, 'responsavel' => [$outro->id], 'situacao' => ['pendente']]))
            ->assertOk()
            ->assertSee('Tarefa do colega')
            ->assertDontSee('Minha tarefa');
    }

    public function test_sem_situacao_marcada_nao_mostra_tarefas(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();
        $this->tarefaDe($usuario, 'Tarefa concluida', SituacaoTarefa::Concluida, today()->addDays(30));

        $this->actingAs($usuario)->get(route('inicio', ['filtrado' => 1]))
            ->assertOk()
            ->assertDontSee('Tarefa concluida')
            ->assertSee('Nenhuma tarefa com esses filtros');
    }

    public function test_filtros_tem_texto_inicial_e_marcar_todos(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->get(route('inicio'))
            ->assertOk()
            ->assertSee('Filtrar por:')
            ->assertSee('Marcar todos');
    }

    public function test_situacoes_do_filtro_em_ordem_alfabetica(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $html = $this->actingAs($usuario)->get(route('inicio'))->assertOk()->getContent();

        $posicoes = array_map(fn (string $texto): int => strpos($html, 'value="'.$texto.'"'), ['atrasada', 'concluida', 'feita', 'pendente']);
        $this->assertSame($posicoes, collect($posicoes)->sort()->values()->all());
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

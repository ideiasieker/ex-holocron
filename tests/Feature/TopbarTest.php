<?php

namespace Tests\Feature;

use App\Enums\NivelAcesso;
use App\Enums\Perfil;
use App\Enums\PrioridadeTarefa;
use App\Models\Contato;
use App\Models\ListaTarefa;
use App\Models\Processo;
use App\Models\Qualificacao;
use App\Models\Tarefa;
use App\Models\User;
use App\Notifications\Aviso;
use App\Services\Cronometro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TopbarTest extends TestCase
{
    use RefreshDatabase;

    public function test_topbar_tem_busca_mais_fonte_notificacoes_e_cronometro(): void
    {
        $this->entrarComDoisFatores();

        $this->get('/')
            ->assertOk()
            ->assertSee('id="busca-global"', false)
            ->assertSee('buscaGlobal(', false)
            ->assertSee('Processo manual')
            ->assertSee('Processo por busca automática')
            ->assertSee('Caso')
            ->assertSee('Atendimento')
            ->assertSee('Tarefa')
            ->assertSee('Evento')
            ->assertSee('Audiência')
            ->assertSee('Contato')
            ->assertSee('Aumentar a fonte')
            ->assertSee('Diminuir a fonte')
            ->assertSee('Notificações')
            ->assertSee('Cronômetro');
    }

    public function test_atalhos_do_mais_abrem_as_paginas_de_criacao(): void
    {
        $this->entrarComDoisFatores();

        $this->get(route('em-construcao', 'nova-tarefa'))->assertOk()->assertSee('Nova tarefa');
        $this->get(route('em-construcao', 'nova-audiencia'))->assertOk()->assertSee('Nova audiência');
    }

    public function test_busca_comeca_no_segundo_caractere_e_ignora_acentos(): void
    {
        $this->entrarComDoisFatores();
        Contato::factory()->create(['nome' => 'João Ávila']);

        $this->getJson(route('busca', ['q' => 'j']))->assertOk()->assertExactJson(['grupos' => []]);

        $resposta = $this->getJson(route('busca', ['q' => 'JOAO AVI']))->assertOk();

        $this->assertSame('Contatos', $resposta->json('grupos.0.nome'));
        $this->assertSame('João Ávila', $resposta->json('grupos.0.itens.0.titulo'));
    }

    public function test_busca_acha_processo_pelo_numero_e_pelo_cliente(): void
    {
        $this->entrarComDoisFatores();
        $processo = Processo::factory()->create();
        $cliente = Contato::factory()->create(['nome' => 'Construtora Horizonte']);
        $processo->contatos()->attach($cliente->id, ['qualificacao_id' => Qualificacao::factory()->create()->id]);

        $porNumero = $this->getJson(route('busca', ['q' => substr($processo->numeroCnjFormatado(), 0, 9)]))->json('grupos');
        $porCliente = $this->getJson(route('busca', ['q' => 'horizonte']))->json('grupos');

        $this->assertContains($processo->numeroCnjFormatado(), collect($porNumero)->firstWhere('nome', 'Processos')['itens'] ? array_column(collect($porNumero)->firstWhere('nome', 'Processos')['itens'], 'titulo') : []);
        $this->assertContains($processo->numeroCnjFormatado(), array_column(collect($porCliente)->firstWhere('nome', 'Processos')['itens'], 'titulo'));
    }

    public function test_busca_respeita_permissoes(): void
    {
        $advogado = $this->entrarComDoisFatores(User::factory()->comDoisFatores()->create(['perfil' => Perfil::Advogado]));
        $privado = Processo::factory()->create(['nivel_acesso' => NivelAcesso::Privado, 'tipo_acao' => 'Ação sigilosa de cobrança']);
        Processo::factory()->create(['tipo_acao' => 'Ação pública de cobrança']);

        $titulos = array_column(collect($this->getJson(route('busca', ['q' => 'cobranca']))->json('grupos'))->firstWhere('nome', 'Processos')['itens'], 'detalhe');

        $this->assertSame(['Ação pública de cobrança'], $titulos);

        $privado->responsaveis()->attach($advogado->id);
        $titulos = array_column(collect($this->getJson(route('busca', ['q' => 'cobranca']))->json('grupos'))->firstWhere('nome', 'Processos')['itens'], 'detalhe');
        $this->assertCount(2, $titulos);
    }

    public function test_busca_acha_tarefas(): void
    {
        $usuario = $this->entrarComDoisFatores();
        Tarefa::factory()->create(['descricao' => 'Revisar petição inicial', 'lista_id' => ListaTarefa::query()->create(['nome' => 'Geral'])->id, 'prioridade' => PrioridadeTarefa::Alta]);

        $grupos = $this->getJson(route('busca', ['q' => 'peticao']))->json('grupos');

        $this->assertSame('Revisar petição inicial', collect($grupos)->firstWhere('nome', 'Tarefas')['itens'][0]['titulo']);
        $this->assertNotNull($usuario);
    }

    public function test_sino_mostra_nao_lidas_e_marca_como_lidas(): void
    {
        $usuario = $this->entrarComDoisFatores();
        $usuario->notify(new Aviso('teste', 'Publicação sem processo cadastrado', 'Identifique o processo.'));
        $usuario->notify(new Aviso('teste', 'Tarefa para conferir', 'Confira.'));

        $this->get('/')->assertSee('2 não lidas')->assertSee('Publicação sem processo cadastrado');
        $this->get(route('notificacoes.index'))->assertOk()->assertSee('Tarefa para conferir');

        $this->post(route('notificacoes.lidas'))->assertRedirect();

        $this->assertSame(0, $usuario->unreadNotifications()->count());
        $this->get('/')->assertDontSee('não lidas');
    }

    public function test_cronometro_ativo_aparece_e_pode_ser_parado(): void
    {
        $usuario = $this->entrarComDoisFatores();
        app(Cronometro::class)->iniciar($usuario, 'Reunião com cliente', processo: Processo::factory()->create());

        $this->get('/')->assertSee('Reunião com cliente')->assertSee(route('cronometro.parar'));

        $this->travel(10)->minutes();
        $this->post(route('cronometro.parar'))->assertSessionHas('status');

        $this->assertNull(app(Cronometro::class)->ativo($usuario));
    }
}

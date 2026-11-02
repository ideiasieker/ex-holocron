<?php

namespace Tests\Feature;

use App\Notifications\Aviso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TopbarTest extends TestCase
{
    use RefreshDatabase;

    public function test_topbar_tem_busca_mais_fonte_e_notificacoes(): void
    {
        $this->entrarComDoisFatores();

        $this->get('/')
            ->assertOk()
            ->assertSee('id="busca-global"', false)
            ->assertSee('buscaGlobal(', false)
            ->assertSee('Processo manual')
            ->assertDontSee('Processo por busca automática')
            ->assertSee('Caso')
            ->assertSee('Atendimento')
            ->assertSee('Tarefa')
            ->assertSee('Evento')
            ->assertSee('Audiência')
            ->assertSee('Contato')
            ->assertSee('Aumentar a fonte')
            ->assertSee('Diminuir a fonte')
            ->assertSee('Notificações');
    }

    public function test_atalhos_do_mais_abrem_as_paginas_de_criacao(): void
    {
        $this->entrarComDoisFatores();

        $this->get(route('em-construcao', 'nova-tarefa'))->assertOk()->assertSee('Nova tarefa');
        $this->get(route('em-construcao', 'nova-audiencia'))->assertOk()->assertSee('Nova audiência');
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
}

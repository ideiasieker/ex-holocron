<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgendaLightboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_semana_mostra_os_sete_dias_lado_a_lado_com_linhas_verticais_e_meias_horas(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($usuario)->get(route('agenda.index', ['modo' => 'semana', 'data' => '2026-11-02']))
            ->assertOk()
            ->assertSee('border-l border-borda')
            ->assertSee('09:30')
            ->assertSee('23:30')
            ->assertSee('Seg 02/11')
            ->assertSee('Dom 08/11');
    }

    public function test_clicar_num_horario_aponta_para_criar_evento_naquele_horario(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($usuario)->get(route('agenda.index', ['modo' => 'dia', 'data' => '2026-11-02']))
            ->assertOk()
            ->assertSee('data-agenda-slot="'.route('eventos.create', ['data' => '2026-11-02 09:30']).'"', false);
    }

    public function test_clicar_no_dia_todo_ou_num_horario_abre_o_cadastro_de_evento_no_lightbox(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        // Dia todo: cria evento na data.
        $this->actingAs($usuario)->get(route('agenda.index', ['modo' => 'dia', 'data' => '2026-11-02']))
            ->assertOk()
            ->assertSee('data-agenda-slot="'.route('eventos.create', ['data' => '2026-11-02']).'"', false)
            ->assertSee('data-agenda-slot="'.route('eventos.create', ['data' => '2026-11-02 14:00']).'"', false);

        // Semana: horários de cada dia.
        $this->actingAs($usuario)->get(route('agenda.index', ['modo' => 'semana', 'data' => '2026-11-02']))
            ->assertOk()
            ->assertSee('data-agenda-slot="'.route('eventos.create', ['data' => '2026-11-04 10:30']).'"', false);

        // O formulário abre em modo embed (sem menu), que é o que o lightbox carrega.
        $this->actingAs($usuario)->get(route('eventos.create', ['data' => '2026-11-02 14:00', 'embed' => 1]))
            ->assertOk()
            ->assertDontSee('aria-label="Menu principal"', false);
    }

    public function test_paginas_normais_tem_a_janela_de_formularios_e_o_modo_embed_nao(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($usuario)->get(route('tarefas.index'))
            ->assertOk()
            ->assertSee('aria-label="Formulário"', false)
            ->assertSee('data-lightbox href="'.route('tarefas.create').'"', false);

        $this->actingAs($usuario)->get(route('tarefas.create', ['embed' => 1]))
            ->assertOk()
            ->assertDontSee('aria-label="Formulário"', false)
            ->assertDontSee('aria-label="Menu principal"', false);
    }

    public function test_lista_comeca_no_ano_vigente_com_o_proprio_usuario_e_todos_os_status(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($usuario)->get(route('agenda.index', ['modo' => 'lista']))
            ->assertOk()
            ->assertSee('value="'.now()->year.'-01-01"', false)
            ->assertSee('value="'.now()->year.'-12-31"', false)
            ->assertSee('Ano vigente ('.now()->year.')')
            ->assertSee('Status: todos')
            ->assertSee('<option value="'.$usuario->id.'"', false);
    }

    public function test_formulario_de_evento_tem_o_titulo_adicionar_evento_e_o_seletor_de_etiquetas_no_cabecalho(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($usuario)->get(route('eventos.create'))
            ->assertOk()
            ->assertSee('Adicionar Evento')
            ->assertSee('id="form-evento"', false)
            ->assertSee('form="form-evento"', false);
    }

    public function test_agenda_abre_em_lista_no_ano_vigente_por_padrao(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($usuario)->get(route('agenda.index'))
            ->assertOk()
            ->assertSee('value="'.now()->year.'-01-01"', false)
            ->assertSee('value="'.now()->year.'-12-31"', false)
            ->assertSee('Ano vigente ('.now()->year.')');
    }

    public function test_casos_e_processos_continuam_como_pagina_propria(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($usuario)->get(route('inicio'))
            ->assertOk()
            ->assertSee('href="'.route('processos.create').'"', false)
            ->assertDontSee('data-lightbox href="'.route('processos.create').'"', false)
            ->assertDontSee('data-lightbox href="'.route('casos.create').'"', false);
    }
}

<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\EscritorioDados;
use App\Models\User;
use App\Support\CoresAgenda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CoresAgendaTest extends TestCase
{
    use RefreshDatabase;

    private function item(string $tipo, Carbon $inicio, string $status = 'aberto'): array
    {
        return ['tipo' => $tipo, 'inicio' => $inicio, 'status' => $status];
    }

    public function test_estado_do_item_atrasado_hoje_futuro_e_concluido(): void
    {
        $this->assertSame('atrasado', CoresAgenda::estadoDoItem($this->item('prazo', today()->subDay())));
        $this->assertSame('hoje', CoresAgenda::estadoDoItem($this->item('tarefa', today()->setTime(15, 0))));
        $this->assertSame('futuro', CoresAgenda::estadoDoItem($this->item('evento', today()->addDays(3))));
        $this->assertNull(CoresAgenda::estadoDoItem($this->item('prazo', today()->subDay(), 'concluido')));
    }

    public function test_sem_personalizacao_valem_os_padroes(): void
    {
        $this->assertSame(CoresAgenda::PADROES['audiencia']['hoje'], CoresAgenda::atuais()['audiencia']['hoje']);
    }

    public function test_cores_do_escritorio_valem_para_todos_os_usuarios(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $cores = ['prazo' => ['atrasado' => '#112233', 'hoje' => '#445566', 'futuro' => '#778899']];

        $this->actingAs($administrador)->put(route('configuracoes.aparencia.agenda'), ['agenda' => $cores])
            ->assertRedirect(route('configuracoes.aparencia'));

        $this->assertSame('#112233', EscritorioDados::atual()->cores_agenda['prazo']['atrasado']);

        CoresAgenda::esquecer();
        $this->actingAs($advogado);
        $this->assertStringContainsString('background-color: #112233', CoresAgenda::estiloDoItem($this->item('prazo', today()->subDay())));
        $this->assertStringContainsString('background-color: #445566', CoresAgenda::estiloDoItem($this->item('prazo', today())));
        $this->assertStringContainsString('background-color: #778899', CoresAgenda::estiloDoItem($this->item('prazo', today()->addDay())));
    }

    public function test_so_administrador_e_advogado_principal_alteram_as_cores(): void
    {
        $principal = User::factory()->semDoisFatores()->create(['perfil' => Perfil::AdvogadoPrincipal]);
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $cores = ['tarefa' => ['atrasado' => '#ABCDEF']];

        $this->actingAs($advogado)->put(route('configuracoes.aparencia.agenda'), ['agenda' => $cores])->assertForbidden();
        $this->actingAs($advogado)->delete(route('configuracoes.aparencia.agenda.restaurar'))->assertForbidden();

        $this->actingAs($principal)->put(route('configuracoes.aparencia.agenda'), ['agenda' => $cores])->assertRedirect();
        $this->assertSame('#ABCDEF', EscritorioDados::atual()->cores_agenda['tarefa']['atrasado']);
    }

    public function test_a_secao_so_aparece_para_quem_gere_a_agenda(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($administrador)->get(route('configuracoes.aparencia'))
            ->assertOk()
            ->assertSee('Cores da agenda');

        $this->actingAs($advogado)->get(route('configuracoes.aparencia'))
            ->assertOk()
            ->assertDontSee('Cores da agenda');
    }

    public function test_item_concluido_nao_usa_cor_de_prazo(): void
    {
        $this->actingAs(User::factory()->semDoisFatores()->create());

        $this->assertStringContainsString('background-color: #F2F2EE', CoresAgenda::estiloDoItem($this->item('prazo', today()->subDay(), 'concluido')));
    }

    public function test_cor_invalida_e_recusada(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($administrador)->put(route('configuracoes.aparencia.agenda'), ['agenda' => ['prazo' => ['atrasado' => 'vermelho']]])
            ->assertSessionHasErrors();
    }

    public function test_restaurar_volta_aos_padroes(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        EscritorioDados::atual()->fill(['cores_agenda' => ['prazo' => ['atrasado' => '#112233']]])->save();

        $this->actingAs($administrador)->delete(route('configuracoes.aparencia.agenda.restaurar'))->assertRedirect();

        CoresAgenda::esquecer();
        $this->assertSame(CoresAgenda::PADROES['prazo']['atrasado'], CoresAgenda::atuais()['prazo']['atrasado']);
    }
}

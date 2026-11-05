<?php

namespace Tests\Feature;

use App\Enums\NivelAcesso;
use App\Enums\Perfil;
use App\Enums\PrioridadeTarefa;
use App\Enums\SituacaoEvento;
use App\Enums\TipoProcesso;
use App\Models\Area;
use App\Models\Atendimento;
use App\Models\Audiencia;
use App\Models\Contato;
use App\Models\Equipe;
use App\Models\Evento;
use App\Models\ListaTarefa;
use App\Models\Processo;
use App\Models\User;
use App\Services\Agenda;
use App\Services\FluxoJuridico;
use App\Services\Prazos;
use App\Services\Tarefas;
use App\Support\GoogleAgenda;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Fase 3, bloco C3: Agenda com eventos, audiências, prazos e tarefas, em
 * lista, dia, semana e mês (especificação 8.1; núcleo D-11, D-23a, D-33, D-77).
 */
class AgendaTelasTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    private User $advogado;

    private User $estagiario;

    private Processo $processo;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-04 09:00:00');
        $this->seed(QualificacoesSeeder::class);
        $this->administrador = User::factory()->administrador()->semDoisFatores()->create();
        $this->advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $this->estagiario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Estagiario]);
        $this->processo = app(FluxoJuridico::class)->abrirProcesso(
            Contato::factory()->create(),
            ['tipo' => TipoProcesso::Extrajudicial, 'area_id' => Area::factory()->create()->id],
            [$this->advogado->id => ['papel' => null]],
        );
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function evento(array $dados = [], ?array $responsaveis = null): Evento
    {
        $evento = Evento::create(['titulo' => 'Reunião de equipe', 'inicio' => '2026-11-05 10:00:00', ...$dados]);
        $evento->responsaveis()->sync($responsaveis ?? [$this->advogado->id]);

        return $evento;
    }

    public function test_agenda_junta_os_quatro_tipos_com_filtro(): void
    {
        $this->evento();
        Audiencia::factory()->create(['processo_id' => $this->processo->id, 'data_hora' => '2026-11-06 14:00:00'])->responsaveis()->attach($this->advogado->id);
        app(Prazos::class)->criar([
            'processo_id' => $this->processo->id, 'descricao' => 'Contestação', 'tipo' => 'legal', 'data_inicio' => '2026-11-01',
            'dias' => 5, 'tipo_contagem' => 'dias_uteis', 'data_fim' => '2026-11-07', 'responsavel_id' => $this->advogado->id,
        ], $this->advogado);
        app(Tarefas::class)->criar([
            'descricao' => 'Ligar para o perito', 'data' => '2026-11-04', 'lista_id' => ListaTarefa::query()->create(['nome' => 'Geral'])->id,
            'prioridade' => PrioridadeTarefa::Media,
        ], [$this->estagiario->id], $this->advogado);

        $semana = $this->actingAs($this->advogado)->get(route('agenda.index', ['modo' => 'semana', 'data' => '2026-11-04']));
        $semana->assertOk()->assertSee('Reunião de equipe')->assertSee('Audiência de conciliação')->assertSee('Prazo: Contestação')->assertSee('Tarefa: Ligar para o perito');
        $this->assertCount(4, $semana->viewData('itens'));

        // Filtro de tipo e de pessoa.
        $this->actingAs($this->advogado)->get(route('agenda.index', ['modo' => 'semana', 'data' => '2026-11-04', 'tipos' => ['prazo']]))
            ->assertSee('Prazo: Contestação')->assertDontSee('Reunião de equipe');
        $this->actingAs($this->estagiario)->get(route('agenda.index', ['modo' => 'semana', 'data' => '2026-11-04', 'pessoas' => [(string) $this->estagiario->id], 'pessoas_aplicado' => 1]))
            ->assertSee('Ligar para o perito')->assertDontSee('Reunião de equipe');

        // Equipe: quem é da equipe.
        $equipe = Equipe::query()->create(['nome' => 'Cível']);
        $equipe->usuarios()->attach($this->advogado->id);
        $this->actingAs($this->administrador)->get(route('agenda.index', ['modo' => 'semana', 'data' => '2026-11-04', 'pessoas' => ['equipe-'.$equipe->id], 'pessoas_aplicado' => 1]))
            ->assertSee('Reunião de equipe')->assertDontSee('Ligar para o perito');

        // Várias pessoas marcadas juntas: soma os itens de cada uma.
        $this->actingAs($this->administrador)->get(route('agenda.index', ['modo' => 'semana', 'data' => '2026-11-04', 'pessoas' => ['equipe-'.$equipe->id, (string) $this->estagiario->id], 'pessoas_aplicado' => 1]))
            ->assertSee('Reunião de equipe')->assertSee('Ligar para o perito');

        // Nada marcado e Aplicar: nenhum item de pessoa.
        $this->actingAs($this->administrador)->get(route('agenda.index', ['modo' => 'semana', 'data' => '2026-11-04', 'pessoas_aplicado' => 1]))
            ->assertDontSee('Reunião de equipe')->assertDontSee('Ligar para o perito');
    }

    public function test_modos_e_alertas_do_prazo(): void
    {
        $this->assertSame('Vence hoje', Agenda::alerta(Carbon::parse('2026-11-04')));
        $this->assertSame('Faltam 3 dias', Agenda::alerta(Carbon::parse('2026-11-07')));
        $this->assertSame('Faltam 15 dias', Agenda::alerta(Carbon::parse('2026-11-19')));
        $this->assertNull(Agenda::alerta(Carbon::parse('2026-11-10')));
        $this->assertSame('Atrasado', Agenda::alerta(Carbon::parse('2026-11-01')));

        $this->evento(['titulo' => 'No mês', 'inicio' => '2026-11-25 15:00:00']);

        foreach (['lista', 'dia', 'semana', 'mes'] as $modo) {
            $this->actingAs($this->advogado)->get(route('agenda.index', ['modo' => $modo]))->assertOk();
        }

        $this->actingAs($this->advogado)->get(route('agenda.index', ['modo' => 'mes']))->assertSee('No mês');
        $this->actingAs($this->advogado)->get(route('agenda.index', ['modo' => 'semana']))->assertDontSee('No mês');
    }

    public function test_lista_da_agenda_nao_tem_bloco_de_atrasados(): void
    {
        app(Tarefas::class)->criar([
            'descricao' => 'Tarefa esquecida', 'data' => '2026-10-30', 'lista_id' => ListaTarefa::query()->create(['nome' => 'Geral'])->id,
            'prioridade' => PrioridadeTarefa::Alta,
        ], [$this->advogado->id], $this->advogado);

        $this->actingAs($this->advogado)->get(route('agenda.index', ['modo' => 'lista']))->assertOk()->assertDontSee('Atrasados');
    }

    public function test_agenda_evento_de_atendimento_e_meet(): void
    {
        $atendimento = Atendimento::factory()->create();

        $this->actingAs($this->advogado)->get(route('eventos.create', ['atendimento' => $atendimento->codigo_publico]))
            ->assertOk()->assertSee('Criar reunião no Meet')->assertSee('Atendimento de');

        $this->actingAs($this->advogado)->post(route('eventos.store'), [
            'titulo' => 'Retorno com o cliente',
            'inicio' => '2026-11-10T15:00',
            'fim' => '2026-11-10T16:00',
            'link_meet' => 'https://meet.google.com/abc-defg-hij',
            'vinculo_tipo' => 'atendimento',
            'vinculo_atendimento' => $atendimento->id,
            'responsaveis' => [$this->advogado->id],
        ])->assertSessionHasNoErrors();

        $evento = Evento::query()->sole();
        $this->assertTrue($evento->atendimento->is($atendimento));
        $this->assertSame(SituacaoEvento::Agendado, $evento->situacao);

        $this->actingAs($this->advogado)->patch(route('eventos.situacao', $evento), ['situacao' => 'realizado'])->assertRedirect();
        $this->assertSame(SituacaoEvento::Realizado, $evento->fresh()->situacao);

        // Fim antes do início é recusado.
        $this->actingAs($this->advogado)->post(route('eventos.store'), [
            'titulo' => 'Errado', 'inicio' => '2026-11-10T15:00', 'fim' => '2026-11-10T14:00', 'vinculo_tipo' => 'nenhum', 'responsaveis' => [$this->advogado->id],
        ])->assertSessionHasErrors('fim');
    }

    public function test_evento_dia_inteiro_e_restricao(): void
    {
        $this->actingAs($this->advogado)->post(route('eventos.store'), [
            'titulo' => 'Feriado forense local', 'dia_inteiro' => 1, 'inicio' => '2026-11-20', 'vinculo_tipo' => 'nenhum', 'responsaveis' => [$this->advogado->id],
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Evento::query()->sole()->dia_inteiro);

        $privado = app(FluxoJuridico::class)->abrirProcesso(
            Contato::factory()->create(),
            ['tipo' => TipoProcesso::Extrajudicial, 'area_id' => $this->processo->area_id, 'nivel_acesso' => NivelAcesso::Privado],
            [$this->administrador->id => ['papel' => null]],
        );
        $restrito = $this->evento(['titulo' => 'Reunião sigilosa', 'processo_id' => $privado->id], [$this->administrador->id]);

        $this->actingAs($this->advogado)->get(route('agenda.index', ['modo' => 'semana', 'data' => '2026-11-05']))->assertDontSee('Reunião sigilosa');
        $this->actingAs($this->advogado)->get(route('eventos.show', $restrito))->assertForbidden();
        $this->actingAs($this->administrador)->get(route('agenda.index', ['modo' => 'semana', 'data' => '2026-11-05']))->assertSee('Reunião sigilosa');

        $this->actingAs($this->advogado)->delete(route('eventos.destroy', $restrito), ['motivo' => 'x'])->assertForbidden();
    }

    public function test_link_para_o_google_agenda(): void
    {
        $link = GoogleAgenda::link('Reunião', Carbon::parse('2026-11-10 15:00:00'), Carbon::parse('2026-11-10 16:30:00'), false, 'Pauta', 'Escritório');
        $this->assertStringStartsWith('https://calendar.google.com/calendar/render?action=TEMPLATE', $link);
        $this->assertStringContainsString('dates=20261110T150000%2F20261110T163000', $link);
        $this->assertStringContainsString('ctz=America%2FSao_Paulo', $link);

        $diaInteiro = GoogleAgenda::link('Prazo', Carbon::parse('2026-11-20'), null, true);
        $this->assertStringContainsString('dates=20261120%2F20261121', $diaInteiro);

        $evento = $this->evento();
        $this->actingAs($this->advogado)->get(route('eventos.show', $evento))->assertOk()->assertSee('Adicionar ao Google Agenda');
    }

    public function test_lista_com_inicio_e_fim_e_visao_anual(): void
    {
        $this->evento(['titulo' => 'Em dezembro', 'inicio' => '2026-12-15 10:00:00']);
        $this->evento(['titulo' => 'Em novembro', 'inicio' => '2026-11-05 10:00:00']);

        $this->actingAs($this->advogado)->get(route('agenda.index', ['modo' => 'lista', 'de' => '2026-12-01', 'ate' => '2026-12-31']))
            ->assertOk()->assertSee('Em dezembro')->assertDontSee('Em novembro')->assertSee('De 01/12/2026 a 31/12/2026');

        // Até um ano.
        $this->actingAs($this->advogado)->get(route('agenda.index', ['modo' => 'lista', 'de' => '2026-01-01', 'ate' => '2027-06-01']))
            ->assertSessionHasErrors('ate');

        $ano = $this->actingAs($this->advogado)->get(route('agenda.index', ['modo' => 'ano']));
        $ano->assertOk()->assertSee('dezembro');
        $this->assertCount(2, $ano->viewData('itens'));
    }

    public function test_assinatura_do_google_agenda_so_quando_ligada(): void
    {
        $this->evento(['titulo' => 'Reunião, com vírgula']);

        // Desligada (dev): o endereço não existe.
        config(['app.agenda_assinatura' => false]);
        $this->actingAs($this->advogado)->post(route('agenda.assinatura.gerar'))->assertNotFound();

        config(['app.agenda_assinatura' => true]);
        $endereco = $this->actingAs($this->advogado)->post(route('agenda.assinatura.gerar'))->assertSessionHas('endereco_assinatura')->getSession()->get('endereco_assinatura');
        $this->assertNotNull($this->advogado->fresh()->agenda_chave_hash);

        auth()->logout();
        $feed = $this->get($endereco);
        $feed->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
        $this->assertStringContainsString('SUMMARY:Reunião\, com vírgula', $feed->getContent());
        $this->assertStringContainsString('DTSTART;TZID=America/Sao_Paulo:20261105T100000', $feed->getContent());

        // Chave errada ou revogada: nada.
        $this->get(str_replace(substr($endereco, -10, 6), 'AAAAAA', $endereco))->assertNotFound();
        $this->actingAs($this->advogado)->delete(route('agenda.assinatura.revogar'));
        auth()->logout();
        $this->get($endereco)->assertNotFound();
    }
}

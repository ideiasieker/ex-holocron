<?php

namespace Tests\Feature;

use App\Enums\SituacaoEvento;
use App\Models\Atendimento;
use App\Models\Contato;
use App\Models\Evento;
use App\Models\User;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventoEmAbertoTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    private Contato $maria;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(QualificacoesSeeder::class);
        $this->administrador = User::factory()->administrador()->semDoisFatores()->create();
        $this->maria = Contato::factory()->create(['nome' => 'Maria Conceição']);
    }

    private function evento(array $extra = []): Evento
    {
        $evento = Evento::query()->create([
            'titulo' => 'Atendimento agendado',
            'inicio' => now()->subDay(),
            'situacao' => SituacaoEvento::Agendado,
            'contato_id' => $this->maria->id,
            'criado_por' => $this->administrador->id,
            ...$extra,
        ]);
        $evento->responsaveis()->attach($this->administrador->id);

        return $evento;
    }

    public function test_cancelar_sem_motivo_mostra_erro(): void
    {
        $evento = $this->evento();

        $this->actingAs($this->administrador)
            ->patch(route('eventos.situacao', $evento), ['situacao' => 'cancelado'])
            ->assertSessionHasErrors('motivo_cancelamento');

        $this->assertSame(SituacaoEvento::Agendado, $evento->refresh()->situacao);
    }

    public function test_cancelar_com_motivo_grava_motivo_e_reabrir_limpa(): void
    {
        $evento = $this->evento();

        $this->actingAs($this->administrador)
            ->patch(route('eventos.situacao', $evento), ['situacao' => 'cancelado', 'motivo_cancelamento' => 'Cliente desistiu']);

        $this->assertSame(SituacaoEvento::Cancelado, $evento->refresh()->situacao);
        $this->assertSame('Cliente desistiu', $evento->motivo_cancelamento);

        $this->actingAs($this->administrador)
            ->patch(route('eventos.situacao', $evento), ['situacao' => 'agendado']);

        $this->assertNull($evento->refresh()->motivo_cancelamento);
    }

    public function test_pendencias_mostram_compromissos_passados_sem_atendimento(): void
    {
        $this->evento(['titulo' => 'Visita passada']);
        $this->evento(['titulo' => 'Visita futura', 'inicio' => now()->addDays(3)]);

        $this->actingAs($this->administrador)->get(route('atendimentos.index'))
            ->assertOk()
            ->assertSee('Em aberto: compromissos sem atendimento registrado')
            ->assertSee('Visita passada')
            ->assertDontSee('Visita futura');
    }

    public function test_registrar_pelo_compromisso_pre_preenche_o_contato_e_realiza_o_evento(): void
    {
        $evento = $this->evento();

        $this->actingAs($this->administrador)
            ->get(route('atendimentos.create', ['evento' => $evento->id]))
            ->assertOk()
            ->assertSee('name="evento_id" value="'.$evento->id.'"', false);

        $this->actingAs($this->administrador)
            ->post(route('atendimentos.store'), [
                'realizado_em' => now()->format('Y-m-d\TH:i'),
                'modalidade' => 'presencial',
                'descricao' => 'Cliente compareceu e trouxe os documentos.',
                'contatos' => [$this->maria->id],
                'contato_principal' => $this->maria->id,
                'responsaveis' => [$this->administrador->id],
                'evento_id' => $evento->id,
            ])
            ->assertSessionDoesntHaveErrors();

        $atendimento = Atendimento::query()->sole();

        $this->assertSame(SituacaoEvento::Realizado, $evento->refresh()->situacao);
        $this->assertSame($atendimento->id, $evento->atendimento_id);
        $this->actingAs($this->administrador)->get(route('atendimentos.index'))->assertDontSee('Atendimento agendado');
    }
}

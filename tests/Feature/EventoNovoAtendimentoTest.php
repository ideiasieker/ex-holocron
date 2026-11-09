<?php

namespace Tests\Feature;

use App\Enums\ModalidadeAtendimento;
use App\Enums\SituacaoEvento;
use App\Models\Atendimento;
use App\Models\Contato;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventoNovoAtendimentoTest extends TestCase
{
    use RefreshDatabase;

    public function test_evento_com_novo_atendimento_cria_o_atendimento_vazio_ligado_ao_evento(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $contato = Contato::factory()->create();

        $this->actingAs($admin)->post(route('eventos.store'), [
            'titulo' => 'Primeira conversa',
            'inicio' => now()->addDay()->setTime(10, 0)->format('Y-m-d\TH:i'),
            'contato_id' => $contato->id,
            'vinculo_tipo' => 'novo_atendimento',
            'responsaveis' => [$admin->id],
        ])->assertRedirect();

        $evento = Evento::query()->where('titulo', 'Primeira conversa')->firstOrFail();
        $atendimento = Atendimento::query()->findOrFail($evento->atendimento_id);

        $this->assertSame(SituacaoEvento::Agendado, $evento->situacao);
        $this->assertNull($atendimento->realizado_em);
        $this->assertSame(ModalidadeAtendimento::Presencial, $atendimento->modalidade);
        $this->assertTrue($atendimento->contatos->contains($contato));
        $this->assertTrue($atendimento->responsaveis->contains($admin));
    }

    public function test_novo_atendimento_exige_contato(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('eventos.store'), [
            'titulo' => 'Sem contato',
            'inicio' => now()->addDay()->setTime(10, 0)->format('Y-m-d\TH:i'),
            'vinculo_tipo' => 'novo_atendimento',
            'responsaveis' => [$admin->id],
        ])->assertSessionHasErrors('contato_id');

        $this->assertSame(0, Atendimento::query()->count());
    }
}

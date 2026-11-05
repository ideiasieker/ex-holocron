<?php

namespace Tests\Feature;

use App\Events\MensagemInternaRecebida;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class MensagemTempoRealTest extends TestCase
{
    use RefreshDatabase;

    public function test_enviar_mensagem_interna_dispara_evento_para_o_destinatario(): void
    {
        Event::fake([MensagemInternaRecebida::class]);
        $remetente = User::factory()->semDoisFatores()->create();
        $destinatario = User::factory()->semDoisFatores()->create();

        $this->actingAs($remetente)->post(route('mensagens.store'), [
            'destinatarios' => [$destinatario->id],
            'assunto' => 'Oi',
            'corpo' => 'Tudo bem?',
        ]);

        Event::assertDispatched(MensagemInternaRecebida::class, fn ($evento) => $evento->destinatarioId === $destinatario->id);
    }
}

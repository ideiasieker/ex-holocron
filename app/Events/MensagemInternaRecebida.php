<?php

namespace App\Events;

use App\Models\MensagemInterna;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Mensagem interna nova para um usuário: avisa a tela aberta da conversa, em tempo real.
 */
class MensagemInternaRecebida implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public MensagemInterna $mensagem,
        public int $destinatarioId,
    ) {}

    /**
     * @return list<Channel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('usuario.'.$this->destinatarioId)];
    }

    public function broadcastAs(): string
    {
        return 'mensagem.recebida';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'raiz' => (string) ($this->mensagem->resposta_a_id ?? $this->mensagem->id),
            'remetente' => (string) $this->mensagem->remetente?->name,
        ];
    }
}

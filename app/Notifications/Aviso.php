<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Aviso interno gravado no banco, exibido em Notificações e na topbar.
 * Usado pelas regras do financeiro (D17, D20, D23, D24; núcleo D-114, D-115).
 */
class Aviso extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $dados
     */
    public function __construct(
        public string $tipo,
        public string $titulo,
        public string $mensagem,
        public array $dados = [],
    ) {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'tipo' => $this->tipo,
            'titulo' => $this->titulo,
            'mensagem' => $this->mensagem,
            ...$this->dados,
        ];
    }
}

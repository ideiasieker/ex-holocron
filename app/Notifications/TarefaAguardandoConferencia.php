<?php

namespace App\Notifications;

use App\Models\Tarefa;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tarefa marcada como feita: Administradores e Advogados Principais
 * conferem e concluem. A primeira conclusão encerra a conferência (núcleo D-53).
 */
class TarefaAguardandoConferencia extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Tarefa $tarefa, public User $feitaPor)
    {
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
            'tipo' => 'tarefa_aguardando_conferencia',
            'titulo' => 'Tarefa feita, aguardando conferência',
            'mensagem' => "{$this->feitaPor->name} marcou como feita a tarefa \"{$this->tarefa->descricao}\". Confira e conclua.",
            'tarefa_id' => $this->tarefa->id,
            'tarefa_codigo_publico' => $this->tarefa->codigo_publico,
        ];
    }
}

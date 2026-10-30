<?php

namespace App\Notifications;

use App\Models\Publicacao;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Publicação chegou sem processo cadastrado: Administrador e Advogado
 * Principal precisam identificar e cadastrar o processo (D42; núcleo D-107;
 * modelo 1.0, seção 3.6). É o cenário de maior risco: prazo correndo sem
 * responsável.
 */
class PublicacaoSemProcesso extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Publicacao $publicacao)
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
            'tipo' => 'publicacao_sem_processo',
            'titulo' => 'Publicação sem processo cadastrado',
            'mensagem' => sprintf(
                'Chegou uma publicação do %s para o processo %s, que não está cadastrado. Identifique e cadastre o processo.',
                $this->publicacao->tribunal,
                $this->publicacao->numero_processo_bruto ?: '(número não informado)',
            ),
            'publicacao_id' => $this->publicacao->id,
            'publicacao_codigo_publico' => $this->publicacao->codigo_publico,
        ];
    }
}

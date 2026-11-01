<?php

namespace App\Jobs;

use App\Mail\CopiaNotificacao;
use App\Models\UsuarioEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * Envia a cópia da notificação para os e-mails pessoais do usuário que marcaram "receber cópia".
 * Nunca envia para o e-mail de acesso, e nunca para e-mails sem a marca.
 */
class EnviarCopiaNotificacao implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $usuarioId, public string $titulo, public string $mensagem, public ?string $link = null) {}

    public function handle(): void
    {
        $destinos = UsuarioEmail::query()
            ->where('usuario_id', $this->usuarioId)
            ->where('receber_copia', true)
            ->pluck('email')
            ->all();

        if ($destinos === []) {
            return;
        }

        Mail::to($destinos)->send(new CopiaNotificacao($this->titulo, $this->mensagem, $this->link));
    }
}

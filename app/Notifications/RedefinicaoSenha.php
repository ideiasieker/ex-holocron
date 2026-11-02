<?php

namespace App\Notifications;

use App\Services\Email\EmailTransacional;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * E-mail com o link de redefinição de senha, em português.
 */
class RedefinicaoSenha extends ResetPassword
{
    /**
     * @param  mixed  $notifiable
     */
    public function toMail($notifiable): MailMessage
    {
        $minutos = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');
        $transacional = app(EmailTransacional::class);

        $mensagem = (new MailMessage)
            ->subject('Redefinição de senha')
            ->greeting('Olá!')
            ->line('Recebemos um pedido para redefinir a senha da sua conta no Holocron.')
            ->action('Redefinir senha', $this->resetUrl($notifiable))
            ->line("Este link vale por {$minutos} minutos.")
            ->line('Se você não pediu a redefinição, ignore este e-mail. Sua senha continua a mesma.')
            ->salutation('Holocron');

        // Usa a configuração de e-mail da tela do Holocron, a mesma das cópias de notificação e do resumo.
        if ($transacional->configurado()) {
            [$endereco, $nome] = $transacional->remetente();
            $mensagem->from($endereco, $nome)->mailer($transacional->preparar());
        }

        return $mensagem;
    }
}

<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Cópia de uma notificação do Holocron para o e-mail pessoal do usuário (e-mail transacional do escritório).
 */
class CopiaNotificacao extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  ?string  $corpoHtml  Corpo em HTML (já com variáveis trocadas e escapadas). Sem ele, vai o texto puro.
     */
    public function __construct(public string $titulo, public string $mensagem, public ?string $link = null, public ?string $remetenteEndereco = null, public ?string $remetenteNome = null, public ?string $corpoHtml = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->remetenteEndereco ? new Address($this->remetenteEndereco, $this->remetenteNome ?: 'Holocron') : null,
            subject: $this->titulo,
        );
    }

    public function content(): Content
    {
        if ($this->corpoHtml !== null) {
            return new Content(view: 'emails.copia-notificacao-html', text: 'emails.copia-notificacao');
        }

        return new Content(text: 'emails.copia-notificacao');
    }
}

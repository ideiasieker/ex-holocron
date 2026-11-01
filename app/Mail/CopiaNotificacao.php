<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Cópia de uma notificação do Holocron para o e-mail pessoal do usuário (e-mail transacional do escritório).
 */
class CopiaNotificacao extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $titulo, public string $mensagem, public ?string $link = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[Holocron] '.$this->titulo);
    }

    public function content(): Content
    {
        return new Content(text: 'emails.copia-notificacao');
    }
}

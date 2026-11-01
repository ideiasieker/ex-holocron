<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Resumo por período (18h ou 07h) enviado para os e-mails pessoais que recebem cópia.
 */
class ResumoDiario extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  list<array{titulo: string, itens: list<string>}>  $secoes
     */
    public function __construct(public string $assunto, public array $secoes, public ?string $remetenteEndereco = null, public ?string $remetenteNome = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->remetenteEndereco ? new Address($this->remetenteEndereco, $this->remetenteNome ?: 'Holocron') : null,
            subject: '[Holocron] '.$this->assunto,
        );
    }

    public function content(): Content
    {
        return new Content(text: 'emails.resumo-diario');
    }
}

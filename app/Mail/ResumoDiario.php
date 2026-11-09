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
    /**
     * @param  list<array{titulo: string, itens: list<string>}>  $secoes
     * @param  ?string  $corpoHtml  Texto do resumo em HTML (já com as seções). Sem ele, vai o texto puro.
     */
    public function __construct(public string $assunto, public array $secoes, public ?string $remetenteEndereco = null, public ?string $remetenteNome = null, public ?string $corpoHtml = null, public ?string $link = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->remetenteEndereco ? new Address($this->remetenteEndereco, $this->remetenteNome ?: 'Holocron') : null,
            subject: $this->assunto,
        );
    }

    public function content(): Content
    {
        if ($this->corpoHtml !== null) {
            return new Content(view: 'emails.copia-notificacao-html', text: 'emails.resumo-diario', with: ['titulo' => $this->assunto]);
        }

        return new Content(text: 'emails.resumo-diario');
    }
}

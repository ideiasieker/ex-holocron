<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * E-mail enviado pela caixa de um alias. O Message-ID é definido antes do envio, para que a cópia
 * gravada em Enviados e a resposta do destinatário fiquem na mesma conversa (D28).
 */
class EmailCaixaMensagem extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  list<string>  $copias
     */
    public function __construct(
        public string $remetente,
        public array $destinatarios,
        public array $copias,
        public string $assunto,
        public string $corpo,
        public string $messageId,
        public ?string $referencia = null,
        public ?string $respondeA = null,
        public array $anexos = [],
        public array $copiasOcultas = [],
    ) {}

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        return array_map(
            fn (array $anexo) => Attachment::fromData(fn () => $anexo['conteudo'], $anexo['nome']),
            $this->anexos,
        );
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->remetente,
            to: $this->destinatarios,
            cc: $this->copias,
            bcc: $this->copiasOcultas,
            subject: $this->assunto,
        );
    }

    public function content(): Content
    {
        return new Content(text: 'emails.texto-simples', with: ['corpo' => $this->corpo]);
    }

    public function headers(): Headers
    {
        return new Headers(
            messageId: $this->messageId,
            references: $this->referencia ? [$this->referencia] : [],
            text: $this->respondeA ? ['In-Reply-To' => $this->respondeA] : [],
        );
    }
}

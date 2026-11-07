<?php

namespace App\Services\Email;

use App\Enums\DirecaoEmail;
use App\Mail\EmailCaixaMensagem;
use App\Models\CaixaEmail;
use App\Models\EmailSincronizado;
use App\Models\EnderecoEmail;
use App\Models\Processo;
use App\Models\User;
use App\Services\Emails;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Envia um e-mail pela caixa do alias do usuário (SMTP) e grava a cópia em Enviados (D28).
 * O SMTP não guarda cópia, por isso a cópia é gravada aqui, só depois do envio dar certo.
 */
class EnvioEmail
{
    public function __construct(private Emails $emails) {}

    /**
     * @param  list<string>  $destinatarios
     * @param  list<string>  $copias
     *
     * @throws RuntimeException quando o alias não é do usuário, a caixa está inativa ou o envio falha
     */
    public function enviar(User $usuario, EnderecoEmail $alias, array $destinatarios, array $copias, string $assunto, string $corpo, ?Processo $processo = null, ?EmailSincronizado $respostaA = null, array $anexos = [], array $copiasOcultas = []): EmailSincronizado
    {
        if ($alias->usuario_id !== $usuario->id) {
            throw new RuntimeException('Você só pode enviar pelos seus aliases.');
        }

        $caixa = $alias->caixa;

        if (! $caixa || ! $caixa->ativo) {
            throw new RuntimeException('A caixa deste alias está inativa.');
        }

        $messageId = '<'.Str::uuid().'@'.Str::after($alias->endereco, '@').'>';
        $nomeMailer = 'caixa_'.$caixa->id;

        config(["mail.mailers.{$nomeMailer}" => $this->configuracaoSmtp($caixa)]);

        try {
            Mail::mailer($nomeMailer)->send(new EmailCaixaMensagem(
                remetente: $alias->endereco,
                destinatarios: $destinatarios,
                copias: $copias,
                assunto: $assunto,
                corpo: $corpo,
                messageId: $messageId,
                referencia: $respostaA ? '<'.$respostaA->message_id.'>' : null,
                respondeA: $respostaA ? '<'.$respostaA->message_id.'>' : null,
                anexos: $anexos,
                copiasOcultas: $copiasOcultas,
            ));
        } catch (\Throwable $erro) {
            throw new RuntimeException('Não consegui enviar: '.mb_substr($erro->getMessage(), 0, 200), 0, $erro);
        }

        $email = EmailSincronizado::query()->create([
            'caixa_id' => $caixa->id,
            'endereco_id' => $alias->id,
            'usuario_id' => $usuario->id,
            'direcao' => DirecaoEmail::Enviado,
            'message_id' => trim($messageId, '<>'),
            'conversa' => $respostaA?->conversa ?? hash('sha256', trim($messageId, '<>')),
            'assunto' => $assunto,
            'remetente' => $alias->endereco,
            'destinatarios' => $destinatarios,
            'copias' => $copias,
            'copias_ocultas' => $copiasOcultas,
            'corpo_texto' => $corpo,
            'anexos' => array_column($anexos, 'nome'),
            'data_email' => Carbon::now(),
            'processo_id' => $processo?->id,
        ]);

        if ($processo !== null) {
            $this->emails->vincularProcesso($email, $processo, $usuario);
        }

        return $email;
    }

    /**
     * Testa o login SMTP da caixa, sem enviar nada. Devolve null se entrou, ou o motivo.
     */
    public function testarSmtp(CaixaEmail $caixa): ?string
    {
        try {
            Mail::build($this->configuracaoSmtp($caixa))->getSymfonyTransport()->start();
        } catch (\Throwable $erro) {
            return 'SMTP: '.mb_substr($erro->getMessage(), 0, 200);
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function configuracaoSmtp(CaixaEmail $caixa): array
    {
        $criptografia = match (strtolower((string) $caixa->seguranca)) {
            'ssl' => 'ssl',
            'tls' => 'tls',
            default => null,
        };

        return [
            'transport' => 'smtp',
            'host' => $caixa->smtp_servidor,
            'port' => $caixa->smtp_porta ?: 465,
            'encryption' => $criptografia,
            'username' => $caixa->login,
            'password' => $caixa->senha,
            'timeout' => 20,
        ];
    }
}

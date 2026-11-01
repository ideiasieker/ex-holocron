<?php

namespace App\Services\Email;

use App\Enums\DirecaoEmail;
use App\Models\CaixaEmail;
use App\Models\EmailSincronizado;
use App\Models\EnderecoEmail;
use App\Services\Emails;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Grava no sistema os e-mails recebidos nas caixas (D28). Cada e-mail vai para o alias que recebeu
 * (quando o alias está cadastrado) e para o usuário dono desse alias. Sem alias cadastrado, só o
 * administrador vê. A sugestão de processo pelo CNJ é guardada, nunca aplicada (D27).
 */
class SincronizacaoEmail
{
    public function __construct(private ClienteImap $imap, private Emails $emails) {}

    /**
     * @return int quantidade de e-mails novos gravados
     */
    public function sincronizarCaixa(CaixaEmail $caixa): int
    {
        try {
            $mensagens = $this->imap->novasMensagens($caixa);
        } catch (Throwable $erro) {
            $caixa->update(['ultimo_erro' => mb_substr($erro->getMessage(), 0, 500)]);

            return 0;
        }

        $gravadas = 0;
        $maiorUid = $caixa->ultimo_uid;

        foreach ($mensagens as $mensagem) {
            $maiorUid = max($maiorUid ?? 0, $mensagem['uid']);

            if (EmailSincronizado::query()->where('caixa_id', $caixa->id)->where('message_id', $mensagem['message_id'])->exists()) {
                continue;
            }

            $email = $this->gravar($caixa, $mensagem);
            $this->emails->sugerirProcesso($email);
            $gravadas++;
        }

        $caixa->update([
            'sincronizado_em' => now(),
            'ultimo_uid' => $maiorUid,
            'ultimo_erro' => null,
        ]);

        return $gravadas;
    }

    /**
     * @param  array<string, mixed>  $mensagem
     */
    private function gravar(CaixaEmail $caixa, array $mensagem): EmailSincronizado
    {
        $destinatarios = [...$mensagem['destinatarios'], ...$mensagem['copias']];
        $endereco = EnderecoEmail::query()->whereIn('endereco', $destinatarios)->first();

        return EmailSincronizado::query()->create([
            'caixa_id' => $caixa->id,
            'endereco_id' => $endereco?->id,
            'usuario_id' => $endereco?->usuario_id,
            'direcao' => DirecaoEmail::Recebido,
            'message_id' => $mensagem['message_id'],
            'in_reply_to' => $mensagem['in_reply_to'],
            'conversa' => $this->conversa($mensagem),
            'assunto' => $mensagem['assunto'],
            'remetente' => $mensagem['remetente'],
            'destinatarios' => $mensagem['destinatarios'],
            'copias' => $mensagem['copias'],
            'corpo_texto' => $mensagem['texto'],
            'corpo_html' => $mensagem['html'],
            'anexos' => $mensagem['anexos'],
            'data_email' => $mensagem['data'] ? Carbon::parse($mensagem['data']) : now(),
        ]);
    }

    /**
     * A conversa é identificada pela primeira mensagem da cadeia (References, senão In-Reply-To, senão a própria).
     *
     * @param  array<string, mixed>  $mensagem
     */
    private function conversa(array $mensagem): string
    {
        $raiz = $mensagem['references'][0] ?? $mensagem['in_reply_to'] ?? $mensagem['message_id'];

        return hash('sha256', (string) $raiz);
    }
}

<?php

namespace App\Services\Email;

use App\Models\CaixaEmail;
use RuntimeException;

/**
 * Lê as mensagens novas de uma caixa pelo IMAP (extensão imap do PHP). Só lê: não marca nem move nada.
 * Cada mensagem volta como array com cabeçalhos, texto, HTML e nomes dos anexos.
 */
class ClienteImap
{
    /**
     * Quantas mensagens recentes buscar na primeira sincronização de uma caixa.
     */
    private const PRIMEIRA_SINCRONIZACAO = 50;

    /**
     * Testa a conexão IMAP da caixa (sem ler mensagens). Devolve null se conectou, ou o motivo.
     */
    public function testarConexao(CaixaEmail $caixa): ?string
    {
        if (! function_exists('imap_open')) {
            return 'A extensão IMAP não está instalada neste servidor.';
        }

        $stream = @imap_open($this->endereco($caixa), (string) $caixa->login, (string) $caixa->senha, OP_READONLY, 1);

        if ($stream === false) {
            return 'IMAP: '.(imap_last_error() ?: 'não consegui conectar');
        }

        imap_close($stream);

        return null;
    }

    /**
     * @return list<array{uid: int, message_id: string, in_reply_to: ?string, references: list<string>, assunto: string, remetente: string, destinatarios: list<string>, copias: list<string>, data: ?string, texto: ?string, html: ?string, anexos: list<string>}>
     *
     * @throws RuntimeException
     */
    public function novasMensagens(CaixaEmail $caixa): array
    {
        if (! function_exists('imap_open')) {
            throw new RuntimeException('A extensão IMAP do PHP não está instalada neste ambiente.');
        }

        $stream = @imap_open($this->endereco($caixa), (string) $caixa->login, (string) $caixa->senha, OP_READONLY, 1);

        if ($stream === false) {
            throw new RuntimeException('Não consegui entrar na caixa: '.(imap_last_error() ?: 'erro desconhecido'));
        }

        try {
            $uids = $this->uidsNovos($stream, $caixa->ultimo_uid);
            $mensagens = [];

            foreach ($uids as $uid) {
                $mensagens[] = $this->ler($stream, $uid);
            }

            return $mensagens;
        } finally {
            imap_close($stream);
        }
    }

    private function endereco(CaixaEmail $caixa): string
    {
        $seguranca = match (strtolower((string) $caixa->seguranca)) {
            'ssl' => '/imap/ssl',
            'tls' => '/imap/tls',
            default => '/imap/notls',
        };

        return '{'.$caixa->imap_servidor.':'.($caixa->imap_porta ?: 993).$seguranca.'/novalidate-cert}INBOX';
    }

    /**
     * @return list<int>
     */
    private function uidsNovos($stream, ?int $ultimoUid): array
    {
        if ($ultimoUid === null) {
            $todos = imap_search($stream, 'ALL', SE_UID) ?: [];

            return array_slice($todos, -self::PRIMEIRA_SINCRONIZACAO);
        }

        // "N:*" sempre devolve ao menos a última mensagem; por isso filtra os UIDs maiores que o último lido.
        $novos = imap_search($stream, 'UID '.($ultimoUid + 1).':*', SE_UID) ?: [];

        return array_values(array_filter($novos, fn (int $uid): bool => $uid > $ultimoUid));
    }

    /**
     * @return array{uid: int, message_id: string, in_reply_to: ?string, references: list<string>, assunto: string, remetente: string, destinatarios: list<string>, copias: list<string>, data: ?string, texto: ?string, html: ?string, anexos: list<string>}
     */
    private function ler($stream, int $uid): array
    {
        $cabecalhos = imap_rfc822_parse_headers((string) imap_fetchheader($stream, $uid, FT_UID));

        $partes = [];
        $this->coletarPartes($stream, $uid, imap_fetchstructure($stream, $uid, FT_UID) ?: (object) [], '', $partes);

        $texto = null;
        $html = null;
        $anexos = [];

        foreach ($partes as $parte) {
            if ($parte['anexo']) {
                $anexos[] = $parte['nome'] ?? 'anexo';

                continue;
            }

            if ($parte['tipo'] === 'text/plain' && $texto === null) {
                $texto = $this->decodificar($stream, $uid, $parte);
            }

            if ($parte['tipo'] === 'text/html' && $html === null) {
                $html = $this->decodificar($stream, $uid, $parte);
            }
        }

        return [
            'uid' => $uid,
            'message_id' => $this->limpar((string) ($cabecalhos->message_id ?? '')) ?: 'uid-'.$uid,
            'in_reply_to' => $this->limpar((string) ($cabecalhos->in_reply_to ?? '')) ?: null,
            'references' => $this->referencias((string) ($cabecalhos->references ?? '')),
            'assunto' => $this->assunto($cabecalhos->subject ?? ''),
            'remetente' => $this->primeiroEndereco($cabecalhos->from ?? []) ?? '',
            'destinatarios' => $this->enderecos($cabecalhos->to ?? []),
            'copias' => $this->enderecos($cabecalhos->cc ?? []),
            'data' => isset($cabecalhos->date) ? date('Y-m-d H:i:s', strtotime((string) $cabecalhos->date) ?: time()) : null,
            'texto' => $texto,
            'html' => $html,
            'anexos' => $anexos,
        ];
    }

    /**
     * Percorre a estrutura MIME e junta cada parte com o seu número (ex.: "1.2").
     *
     * @param  list<array{numero: string, tipo: string, codificacao: int, charset: ?string, nome: ?string, anexo: bool}>  $partes
     */
    private function coletarPartes($stream, int $uid, object $estrutura, string $numero, array &$partes): void
    {
        if (! isset($estrutura->parts)) {
            $partes[] = [
                'numero' => $numero === '' ? '1' : $numero,
                'tipo' => $this->tipo($estrutura),
                'codificacao' => (int) ($estrutura->encoding ?? 0),
                'charset' => $this->parametro($estrutura, 'charset'),
                'nome' => $this->parametro($estrutura, 'name') ?? $this->parametro($estrutura, 'filename'),
                'anexo' => $this->ehAnexo($estrutura),
            ];

            return;
        }

        foreach ($estrutura->parts as $indice => $filha) {
            $filhaNumero = $numero === '' ? (string) ($indice + 1) : $numero.'.'.($indice + 1);
            $this->coletarPartes($stream, $uid, $filha, $filhaNumero, $partes);
        }
    }

    /**
     * @param  array{numero: string, tipo: string, codificacao: int, charset: ?string, nome: ?string, anexo: bool}  $parte
     */
    private function decodificar($stream, int $uid, array $parte): string
    {
        $bruto = (string) imap_fetchbody($stream, $uid, $parte['numero'], FT_UID);

        $dados = match ($parte['codificacao']) {
            3 => (string) base64_decode($bruto, true) ?: base64_decode($bruto),
            4 => quoted_printable_decode($bruto),
            default => $bruto,
        };

        $charset = strtoupper((string) $parte['charset']);

        if ($charset !== '' && $charset !== 'UTF-8') {
            $dados = (string) @mb_convert_encoding($dados, 'UTF-8', $charset);
        }

        return $dados;
    }

    private function tipo(object $estrutura): string
    {
        if ((int) ($estrutura->type ?? 0) !== 0) {
            return 'outro';
        }

        return 'text/'.strtolower((string) ($estrutura->subtype ?? 'plain'));
    }

    private function ehAnexo(object $estrutura): bool
    {
        if ($this->parametro($estrutura, 'filename') !== null || $this->parametro($estrutura, 'name') !== null) {
            return (int) ($estrutura->type ?? 0) !== 0 || strtolower((string) ($estrutura->disposition ?? '')) === 'attachment';
        }

        return false;
    }

    private function parametro(object $estrutura, string $nome): ?string
    {
        foreach ([...($estrutura->parameters ?? []), ...($estrutura->dparameters ?? [])] as $parametro) {
            if (strtolower((string) $parametro->attribute) === $nome) {
                return (string) $parametro->value;
            }
        }

        return null;
    }

    private function assunto(string $bruto): string
    {
        $partes = imap_mime_header_decode($bruto) ?: [];

        return trim(implode('', array_map(fn ($parte) => $parte->text, $partes)));
    }

    /**
     * @param  array<int, object>  $lista
     * @return list<string>
     */
    private function enderecos(array $lista): array
    {
        return array_values(array_filter(array_map(fn (object $endereco): ?string => $this->enderecoDeCabecalho($endereco), $lista)));
    }

    /**
     * @param  array<int, object>  $lista
     */
    private function primeiroEndereco(array $lista): ?string
    {
        return $this->enderecos($lista)[0] ?? null;
    }

    private function enderecoDeCabecalho(object $endereco): ?string
    {
        if (blank($endereco->mailbox ?? null) || blank($endereco->host ?? null)) {
            return null;
        }

        return strtolower($endereco->mailbox.'@'.$endereco->host);
    }

    /**
     * @return list<string>
     */
    private function referencias(string $bruto): array
    {
        preg_match_all('/<[^>]+>/', $bruto, $encontrados);

        return array_map(fn (string $id): string => trim($id, '<> '), $encontrados[0]);
    }

    private function limpar(string $valor): string
    {
        return trim($valor, " \t\r\n<>");
    }
}

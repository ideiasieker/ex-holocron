<?php

namespace App\Services;

use App\Models\ConexaoGoogle;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Conexão com a conta Google do escritório: Drive (arquivos e backups) e Calendar com Meet.
 * Todas as chamadas usam HTTP direto na API do Google, sem biblioteca extra.
 */
class GoogleWorkspace
{
    private const AUTORIZACAO = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN = 'https://oauth2.googleapis.com/token';

    private const DRIVE = 'https://www.googleapis.com/drive/v3';

    private const UPLOAD = 'https://www.googleapis.com/upload/drive/v3';

    private const AGENDA = 'https://www.googleapis.com/calendar/v3';

    private const MEET = 'https://meet.googleapis.com/v2';

    public function configurado(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret')) && filled(config('services.google.redirect_uri'));
    }

    public function urlDeAutorizacao(string $estado): string
    {
        return self::AUTORIZACAO.'?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => config('services.google.redirect_uri'),
            'response_type' => 'code',
            'scope' => config('services.google.escopos'),
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $estado,
        ]);
    }

    /**
     * Troca o código de autorização por tokens e guarda a conexão.
     */
    public function conectar(string $codigo, ?int $usuarioId): ConexaoGoogle
    {
        $resposta = Http::asForm()->post(self::TOKEN, [
            'code' => $codigo,
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => config('services.google.redirect_uri'),
            'grant_type' => 'authorization_code',
        ]);

        if ($resposta->failed() || blank($resposta->json('refresh_token'))) {
            throw new RuntimeException('O Google não devolveu a autorização. Tente conectar de novo.');
        }

        $conta = Http::withToken($resposta->json('access_token'))->get('https://openidconnect.googleapis.com/v1/userinfo')->json('email');

        $conexao = ConexaoGoogle::atual() ?? new ConexaoGoogle;
        $conexao->fill([
            'conta_email' => $conta,
            'refresh_token' => $resposta->json('refresh_token'),
            'access_token' => $resposta->json('access_token'),
            'expira_em' => now()->addSeconds((int) $resposta->json('expires_in', 3600) - 120),
            'conectado_por' => $usuarioId,
        ])->save();

        return $conexao;
    }

    /**
     * Token de acesso válido. Renova quando está perto de vencer.
     */
    public function token(): string
    {
        $conexao = ConexaoGoogle::atual() ?? throw new RuntimeException('A conta Google não está conectada.');

        if ($conexao->access_token && $conexao->expira_em?->isFuture()) {
            return $conexao->access_token;
        }

        $resposta = Http::asForm()->post(self::TOKEN, [
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'refresh_token' => $conexao->refresh_token,
            'grant_type' => 'refresh_token',
        ]);

        if ($resposta->failed()) {
            throw new RuntimeException('A conexão com o Google expirou. Conecte a conta de novo.');
        }

        $conexao->forceFill([
            'access_token' => $resposta->json('access_token'),
            'expira_em' => now()->addSeconds((int) $resposta->json('expires_in', 3600) - 120),
        ])->save();

        return (string) $resposta->json('access_token');
    }

    /**
     * Cria a pasta de backups no Drive (se ainda não existir) e a guarda na conexão.
     */
    public function pastaDeBackup(): string
    {
        $conexao = ConexaoGoogle::atual() ?? throw new RuntimeException('A conta Google não está conectada.');

        if (filled($conexao->pasta_backup_id)) {
            return (string) $conexao->pasta_backup_id;
        }

        $resposta = Http::withToken($this->token())->post(self::DRIVE.'/files', [
            'name' => 'Holocron - Backups',
            'mimeType' => 'application/vnd.google-apps.folder',
        ]);

        if ($resposta->failed()) {
            throw new RuntimeException('Não consegui criar a pasta de backups no Drive.');
        }

        $conexao->forceFill(['pasta_backup_id' => $resposta->json('id'), 'pasta_backup_nome' => 'Holocron - Backups'])->save();

        return (string) $resposta->json('id');
    }

    /**
     * Envia um arquivo para uma pasta do Drive (upload simples, até alguns MB).
     *
     * @return array<string, mixed>
     */
    public function enviarArquivo(string $pastaId, string $nome, string $conteudo, string $tipo = 'application/octet-stream'): array
    {
        $limite = 20 * 1024 * 1024;

        if (strlen($conteudo) > $limite) {
            throw new RuntimeException('Arquivo grande demais para o envio direto ao Drive (limite de 20 MB).');
        }

        $fronteira = Str::uuid()->toString();
        $corpo = "--{$fronteira}\r\nContent-Type: application/json; charset=UTF-8\r\n\r\n"
            .json_encode(['name' => $nome, 'parents' => [$pastaId]], JSON_UNESCAPED_UNICODE)
            ."\r\n--{$fronteira}\r\nContent-Type: {$tipo}\r\n\r\n{$conteudo}\r\n--{$fronteira}--";

        $resposta = Http::withToken($this->token())
            ->withHeaders(['Content-Type' => 'multipart/related; boundary='.$fronteira])
            ->withBody($corpo, 'multipart/related')
            ->post(self::UPLOAD.'/files?uploadType=multipart&fields=id,name,webViewLink');

        if ($resposta->failed()) {
            throw new RuntimeException('Não consegui enviar o arquivo ao Drive: '.mb_substr((string) $resposta->body(), 0, 160));
        }

        return $resposta->json();
    }

    /**
     * Cria um evento no Calendar com link do Google Meet. Devolve o link da reunião.
     *
     * @param  list<string>  $convidados
     */
    /**
     * Link de download da gravação de uma reunião do Meet, pelo link da reunião. Null enquanto não houver gravação.
     */
    public function gravacaoDaReuniao(string $linkMeet): ?string
    {
        $codigo = basename((string) parse_url($linkMeet, PHP_URL_PATH));

        if ($codigo === '' || $codigo === '/') {
            return null;
        }

        $registros = Http::withToken($this->token())->get(self::MEET.'/conferenceRecords', [
            'filter' => 'space.meeting_code = "'.$codigo.'"',
        ]);

        if ($registros->status() === 403) {
            throw new RuntimeException('A conta Google precisa ser reconectada para ler as gravações do Meet (Configurações › Integrações › Conta Google).');
        }

        if ($registros->failed()) {
            throw new RuntimeException('O Google respondeu com erro ao buscar a reunião: '.$registros->status());
        }

        foreach ($registros->json('conferenceRecords', []) as $registro) {
            $gravacoes = Http::withToken($this->token())->get(self::MEET.'/'.$registro['name'].'/recordings');

            if ($gravacoes->failed()) {
                continue;
            }

            foreach ($gravacoes->json('recordings', []) as $gravacao) {
                $link = $gravacao['driveDestination']['exportUri'] ?? null;

                if (is_string($link) && str_starts_with($link, 'https://')) {
                    return $link;
                }
            }
        }

        return null;
    }

    public function criarReuniao(string $titulo, \DateTimeInterface $inicio, \DateTimeInterface $fim, array $convidados = [], string $descricao = ''): string
    {
        $resposta = Http::withToken($this->token())
            ->post(self::AGENDA.'/calendars/primary/events?conferenceDataVersion=1', [
                'summary' => $titulo,
                'description' => $descricao,
                'start' => ['dateTime' => $inicio->format(\DateTimeInterface::RFC3339)],
                'end' => ['dateTime' => $fim->format(\DateTimeInterface::RFC3339)],
                'attendees' => array_map(fn (string $e): array => ['email' => $e], $convidados),
                'conferenceData' => ['createRequest' => ['requestId' => Str::uuid()->toString(), 'conferenceSolutionKey' => ['type' => 'hangoutsMeet']]],
            ]);

        if ($resposta->failed()) {
            throw new RuntimeException('Não consegui criar a reunião no Google: '.mb_substr((string) $resposta->body(), 0, 160));
        }

        return (string) ($resposta->json('hangoutLink') ?? $resposta->json('conferenceData.entryPoints.0.uri') ?? '');
    }
}

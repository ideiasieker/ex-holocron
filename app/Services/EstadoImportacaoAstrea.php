<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Estado da última importação do Astrea enviada pela tela. Fica em arquivo privado
 * (sem nomes de clientes): situação, horários e contagens.
 */
class EstadoImportacaoAstrea
{
    public const EM_FILA = 'em_fila';

    public const EM_ANDAMENTO = 'em_andamento';

    public const CONCLUIDA = 'concluida';

    public const ERRO = 'erro';

    /** Depois deste prazo, uma importação parada na fila deixa de bloquear a tela. */
    private const PRAZO_HORAS = 6;

    public static function caminho(): string
    {
        return Storage::disk('local')->path('importacoes-astrea/estado.json');
    }

    /**
     * @return array<string, mixed>
     */
    public static function ler(): array
    {
        if (! is_file(self::caminho())) {
            return [];
        }

        return json_decode((string) file_get_contents(self::caminho()), true) ?? [];
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public static function gravar(array $dados): void
    {
        $atual = self::ler();
        $novo = array_merge($atual, $dados, ['atualizado_em' => now()->toIso8601String()]);

        $pasta = dirname(self::caminho());
        if (! is_dir($pasta)) {
            mkdir($pasta, 0700, true);
        }

        file_put_contents(self::caminho(), json_encode($novo, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    public static function emAndamento(): bool
    {
        $estado = self::ler();

        if (! in_array($estado['status'] ?? null, [self::EM_FILA, self::EM_ANDAMENTO], true)) {
            return false;
        }

        $atualizadoEm = Carbon::parse($estado['atualizado_em'] ?? now());

        return $atualizadoEm->gt(now()->subHours(self::PRAZO_HORAS));
    }
}

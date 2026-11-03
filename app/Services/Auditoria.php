<?php

namespace App\Services;

use App\Enums\AcaoAuditoria;
use App\Jobs\GravarLogAuditoria;
use App\Support\Importacao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Ponto único de registro de auditoria (D14). Monta o registro e o envia
 * para a fila; o worker grava no banco remoto (contexto v0.2, seção 7.6).
 */
class Auditoria
{
    /**
     * @param  array<string, mixed>|null  $dadosAntes
     * @param  array<string, mixed>|null  $dadosDepois
     */
    public function registrar(
        AcaoAuditoria $acao,
        string $entidade,
        ?int $entidadeId = null,
        ?string $entidadeCodigoPublico = null,
        ?array $dadosAntes = null,
        ?array $dadosDepois = null,
        ?int $usuarioId = null,
        ?string $emailInformado = null,
    ): void {
        $dados = [
            'ambiente' => (string) config('app.env'),
            'usuario_id' => $usuarioId ?? Auth::id(),
            'email_informado' => $emailInformado,
            'acao' => $acao->value,
            'entidade' => $entidade,
            'entidade_id' => $entidadeId,
            'entidade_codigo_publico' => $entidadeCodigoPublico,
            'dados_antes' => $dadosAntes,
            'dados_depois' => $dadosDepois,
            'ip' => request()?->ip(),
            'criado_em' => now()->toDateTimeString(),
        ];

        // Durante a importação do Astrea, a auditoria é gravada na hora: milhares de jobs na fila
        // atrasariam a própria importação.
        if (Importacao::emCurso()) {
            GravarLogAuditoria::dispatchSync($dados);

            return;
        }

        GravarLogAuditoria::dispatch($dados)->afterCommit();
    }

    /**
     * Registra uma ação sobre um model (tabela, id e codigo_publico).
     *
     * @param  array<string, mixed>|null  $dadosAntes
     * @param  array<string, mixed>|null  $dadosDepois
     */
    public function registrarModelo(
        AcaoAuditoria $acao,
        Model $model,
        ?array $dadosAntes = null,
        ?array $dadosDepois = null,
    ): void {
        $chave = $model->getKey();

        $this->registrar(
            acao: $acao,
            entidade: $model->getTable(),
            entidadeId: is_numeric($chave) ? (int) $chave : null,
            entidadeCodigoPublico: $model->getAttribute('codigo_publico'),
            dadosAntes: $dadosAntes,
            dadosDepois: $dadosDepois,
        );
    }
}

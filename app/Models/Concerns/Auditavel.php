<?php

namespace App\Models\Concerns;

use App\Enums\AcaoAuditoria;
use App\Services\Auditoria;
use Illuminate\Support\Str;

/**
 * Audita criação, alteração, exclusão e restauração do model, com os dados
 * antes e depois (D14). Campos ocultos ($hidden), colunas de busca
 * normalizada e updated_at ficam de fora.
 */
trait Auditavel
{
    public static function bootAuditavel(): void
    {
        static::created(function (self $model): void {
            app(Auditoria::class)->registrarModelo(
                AcaoAuditoria::Criar,
                $model,
                dadosDepois: $model->dadosAuditaveis($model->getAttributes()),
            );
        });

        static::updated(function (self $model): void {
            $alteracoes = $model->getChanges();

            // A restauração também salva o model; ela é registrada no evento "restored".
            if (method_exists($model, 'getDeletedAtColumn') && array_key_exists($model->getDeletedAtColumn(), $alteracoes)) {
                return;
            }

            $depois = $model->dadosAuditaveis($alteracoes);

            if ($depois === []) {
                return;
            }

            app(Auditoria::class)->registrarModelo(
                AcaoAuditoria::Editar,
                $model,
                dadosAntes: array_intersect_key($model->getOriginal(), $depois),
                dadosDepois: $depois,
            );
        });

        static::deleted(function (self $model): void {
            $exclusaoDefinitiva = ! method_exists($model, 'isForceDeleting') || $model->isForceDeleting();

            app(Auditoria::class)->registrarModelo(
                AcaoAuditoria::Excluir,
                $model,
                dadosAntes: $exclusaoDefinitiva ? $model->dadosAuditaveis($model->getAttributes()) : null,
                dadosDepois: $exclusaoDefinitiva
                    ? ['exclusao_definitiva' => true]
                    : array_intersect_key(
                        $model->getAttributes(),
                        array_flip(['deleted_at', 'excluido_por', 'excluido_em', 'motivo_exclusao']),
                    ),
            );
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(function (self $model): void {
                app(Auditoria::class)->registrarModelo(
                    AcaoAuditoria::Restaurar,
                    $model,
                    dadosDepois: ['deleted_at' => null],
                );
            });
        }
    }

    /**
     * Remove do registro campos sensíveis ou sem valor para a auditoria.
     *
     * @param  array<string, mixed>  $dados
     * @return array<string, mixed>
     */
    protected function dadosAuditaveis(array $dados): array
    {
        $ignorados = array_merge($this->getHidden(), [$this->getUpdatedAtColumn()]);

        return collect($dados)
            ->except($ignorados)
            ->reject(fn (mixed $valor, string $campo): bool => Str::endsWith($campo, '_busca'))
            ->all();
    }
}

<?php

namespace App\Models\Concerns;

use App\Exceptions\MotivoExclusaoObrigatorioException;
use App\Services\ExclusoesDefinitivas;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use LogicException;

/**
 * Exclusão sempre lógica (contexto v0.2, seção 7.4), registrando quem
 * excluiu, quando e por quê. A restauração limpa esses campos e mantém o
 * mesmo id.
 *
 * O model precisa ter as colunas da macro de migração camposExclusao().
 */
trait RegistraExclusao
{
    use SoftDeletes;

    public static function bootRegistraExclusao(): void
    {
        static::deleting(function (self $model): void {
            // Exclusão definitiva só com aprovação do administrador (solicitacoes_exclusao).
            if ($model->isForceDeleting()) {
                if (! ExclusoesDefinitivas::autorizada()) {
                    throw new LogicException('Exclusão definitiva só com aprovação do administrador: use App\Services\ExclusoesDefinitivas (contexto v0.2, seção 7.3).');
                }

                return;
            }

            if (blank($model->motivo_exclusao)) {
                throw MotivoExclusaoObrigatorioException::para($model);
            }

            $model->excluido_por = Auth::id();
        });

        static::restoring(function (self $model): void {
            // Restauração só pelo administrador, com o mesmo id (contexto v0.2, seção 7.3).
            $usuario = Auth::user();

            if ($usuario !== null && Gate::forUser($usuario)->denies('restaurar-registros')) {
                throw new AuthorizationException('Só o administrador restaura registros excluídos.');
            }

            $model->excluido_por = null;
            $model->excluido_em = null;
            $model->motivo_exclusao = null;
        });
    }

    public function initializeRegistraExclusao(): void
    {
        $this->mergeCasts(['excluido_em' => 'datetime']);
    }

    /**
     * Exclui o registro informando o motivo, que é obrigatório.
     */
    public function excluir(string $motivo): bool
    {
        $this->motivo_exclusao = trim($motivo);

        return (bool) $this->delete();
    }

    /**
     * Grava os campos de exclusão junto com o deleted_at.
     */
    protected function runSoftDelete(): void
    {
        $query = $this->setKeysForSaveQuery($this->newModelQuery());

        $time = $this->freshTimestamp();

        $columns = [
            $this->getDeletedAtColumn() => $this->fromDateTime($time),
            'excluido_por' => $this->excluido_por,
            'excluido_em' => $this->fromDateTime($time),
            'motivo_exclusao' => $this->motivo_exclusao,
        ];

        $this->{$this->getDeletedAtColumn()} = $time;
        $this->excluido_em = $time;

        if ($this->usesTimestamps() && ! is_null($this->getUpdatedAtColumn())) {
            $this->{$this->getUpdatedAtColumn()} = $time;

            $columns[$this->getUpdatedAtColumn()] = $this->fromDateTime($time);
        }

        $query->update($columns);

        $this->syncOriginalAttributes(array_keys($columns));

        $this->fireModelEvent('trashed', false);
    }
}

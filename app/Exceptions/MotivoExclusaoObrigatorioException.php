<?php

namespace App\Exceptions;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Toda exclusão precisa de motivo (contexto v0.2, seção 3.1).
 */
class MotivoExclusaoObrigatorioException extends LogicException
{
    public static function para(Model $model): self
    {
        return new self(sprintf(
            'Informe o motivo para excluir %s #%s. Use o método excluir($motivo).',
            class_basename($model),
            $model->getKey(),
        ));
    }
}

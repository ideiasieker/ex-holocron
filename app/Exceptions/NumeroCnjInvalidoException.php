<?php

namespace App\Exceptions;

use DomainException;

/**
 * Processo judicial sem número CNJ válido (D09, D-55).
 */
class NumeroCnjInvalidoException extends DomainException
{
    public static function para(?string $numero): self
    {
        return new self(blank($numero)
            ? 'Processo judicial precisa de número CNJ.'
            : "Número CNJ inválido: {$numero}. Confira os 20 dígitos e os dígitos verificadores.");
    }
}

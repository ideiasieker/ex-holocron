<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * O disco OneDrive foi usado sem as credenciais do Microsoft Graph (D02).
 */
class OneDriveNaoConfiguradoException extends RuntimeException
{
    /**
     * @param  list<string>  $variaveisAusentes
     */
    public static function credenciaisAusentes(array $variaveisAusentes): self
    {
        return new self(
            'Disco OneDrive sem credenciais do Microsoft Graph. Defina no .env: '
            .implode(', ', $variaveisAusentes).'.'
        );
    }
}

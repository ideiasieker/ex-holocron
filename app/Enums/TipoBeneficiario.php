<?php

namespace App\Enums;

/**
 * Beneficiário do rateio: usuário ou contato externo, como quem indicou (D11).
 */
enum TipoBeneficiario: string
{
    case Usuario = 'usuario';
    case Contato = 'contato';

    public function rotulo(): string
    {
        return match ($this) {
            self::Usuario => 'Usuário',
            self::Contato => 'Contato',
        };
    }
}

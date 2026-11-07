<?php

namespace App\Enums;

/**
 * Beneficiário do rateio: usuário ou contato externo, como quem indicou (D11), ou o responsável do
 * processo, sem usuário fixo na regra (decisão de 07/11/2026).
 */
enum TipoBeneficiario: string
{
    case Usuario = 'usuario';
    case Contato = 'contato';
    case Responsavel = 'responsavel';

    public function rotulo(): string
    {
        return match ($this) {
            self::Usuario => 'Usuário',
            self::Contato => 'Contato',
            self::Responsavel => 'Responsável do processo',
        };
    }
}

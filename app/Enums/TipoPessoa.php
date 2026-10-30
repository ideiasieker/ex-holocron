<?php

namespace App\Enums;

/**
 * Tipo do contato (D-90): Pessoa Física ou Pessoa Jurídica.
 */
enum TipoPessoa: string
{
    case Fisica = 'pf';
    case Juridica = 'pj';

    public function rotulo(): string
    {
        return match ($this) {
            self::Fisica => 'Pessoa Física',
            self::Juridica => 'Pessoa Jurídica',
        };
    }
}

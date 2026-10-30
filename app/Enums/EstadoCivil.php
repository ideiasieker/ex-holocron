<?php

namespace App\Enums;

/**
 * Estado civil do contato pessoa física (especificação 8.1, Clientes).
 */
enum EstadoCivil: string
{
    case Solteiro = 'solteiro';
    case Casado = 'casado';
    case UniaoEstavel = 'uniao_estavel';
    case Separado = 'separado';
    case Divorciado = 'divorciado';
    case Viuvo = 'viuvo';

    public function rotulo(): string
    {
        return match ($this) {
            self::Solteiro => 'Solteiro(a)',
            self::Casado => 'Casado(a)',
            self::UniaoEstavel => 'União estável',
            self::Separado => 'Separado(a)',
            self::Divorciado => 'Divorciado(a)',
            self::Viuvo => 'Viúvo(a)',
        };
    }
}

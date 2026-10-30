<?php

namespace App\Enums;

/**
 * Polo de atuação no processo (modelo de dados 1.0, seção 2.4).
 */
enum Polo: string
{
    case Ativo = 'ativo';
    case Passivo = 'passivo';
    case Terceiro = 'terceiro';

    public function rotulo(): string
    {
        return match ($this) {
            self::Ativo => 'Polo ativo',
            self::Passivo => 'Polo passivo',
            self::Terceiro => 'Terceiro',
        };
    }
}

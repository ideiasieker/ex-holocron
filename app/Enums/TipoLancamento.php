<?php

namespace App\Enums;

/**
 * Receita ou despesa (modelo de dados 1.0, seção 5.2).
 */
enum TipoLancamento: string
{
    case Receita = 'receita';
    case Despesa = 'despesa';

    public function rotulo(): string
    {
        return match ($this) {
            self::Receita => 'Receita',
            self::Despesa => 'Despesa',
        };
    }
}

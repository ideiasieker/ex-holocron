<?php

namespace App\Enums;

/**
 * Lado do advogado vinculado ao processo (modelo de dados 1.0, seção 2.5).
 */
enum LadoAdvogado: string
{
    case Nosso = 'nosso';
    case Contrario = 'contrario';

    public function rotulo(): string
    {
        return match ($this) {
            self::Nosso => 'Do escritório',
            self::Contrario => 'Da parte contrária',
        };
    }
}

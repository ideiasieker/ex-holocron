<?php

namespace App\Enums;

/**
 * Natureza do prazo (modelo de dados 1.0, seção 3.3).
 */
enum TipoPrazo: string
{
    case Legal = 'legal';
    case Interno = 'interno';
    case Contratual = 'contratual';

    public function rotulo(): string
    {
        return match ($this) {
            self::Legal => 'Legal',
            self::Interno => 'Interno',
            self::Contratual => 'Contratual',
        };
    }
}

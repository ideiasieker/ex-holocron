<?php

namespace App\Enums;

/**
 * Modalidade de contagem do prazo (modelo de dados 1.0, seção 3.3).
 */
enum TipoContagem: string
{
    case DiasUteis = 'dias_uteis';
    case DiasCorridos = 'dias_corridos';

    public function rotulo(): string
    {
        return match ($this) {
            self::DiasUteis => 'Dias úteis',
            self::DiasCorridos => 'Dias corridos',
        };
    }
}

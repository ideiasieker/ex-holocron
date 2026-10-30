<?php

namespace App\Enums;

/**
 * Situação e resultado da audiência (modelo 1.0, seção 4.2; núcleo D-86a).
 */
enum SituacaoAudiencia: string
{
    case Designada = 'designada';
    case Realizada = 'realizada';
    case Adiada = 'adiada';
    case Redesignada = 'redesignada';
    case Cancelada = 'cancelada';

    public function rotulo(): string
    {
        return match ($this) {
            self::Designada => 'Designada',
            self::Realizada => 'Realizada',
            self::Adiada => 'Adiada',
            self::Redesignada => 'Redesignada',
            self::Cancelada => 'Cancelada',
        };
    }
}

<?php

namespace App\Enums;

/**
 * Situação do prazo (modelo 1.0, seção 3.3; núcleo D-84).
 */
enum SituacaoPrazo: string
{
    case Aberto = 'aberto';
    case Cumprido = 'cumprido';
    case Perdido = 'perdido';
    case Suspenso = 'suspenso';
    case Cancelado = 'cancelado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Aberto => 'Aberto',
            self::Cumprido => 'Cumprido',
            self::Perdido => 'Perdido',
            self::Suspenso => 'Suspenso',
            self::Cancelado => 'Cancelado',
        };
    }
}

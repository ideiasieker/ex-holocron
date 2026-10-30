<?php

namespace App\Enums;

/**
 * Por que não há expediente no dia (modelo 1.0, observação da seção 3.5).
 */
enum TipoDiaSemExpediente: string
{
    case Feriado = 'feriado';
    case Suspensao = 'suspensao';
    case Recesso = 'recesso';

    public function rotulo(): string
    {
        return match ($this) {
            self::Feriado => 'Feriado',
            self::Suspensao => 'Suspensão de expediente',
            self::Recesso => 'Recesso forense',
        };
    }
}

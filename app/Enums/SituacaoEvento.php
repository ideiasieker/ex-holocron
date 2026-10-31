<?php

namespace App\Enums;

/**
 * Situação do evento da Agenda.
 */
enum SituacaoEvento: string
{
    case Agendado = 'agendado';
    case Realizado = 'realizado';
    case Cancelado = 'cancelado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Agendado => 'Agendado',
            self::Realizado => 'Realizado',
            self::Cancelado => 'Cancelado',
        };
    }
}

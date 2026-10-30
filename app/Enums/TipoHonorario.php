<?php

namespace App\Enums;

/**
 * Tipo de honorário da proposta (especificação 8.1, Atendimentos).
 */
enum TipoHonorario: string
{
    case Consulta = 'consulta';
    case Inicial = 'inicial';
    case Mensalidade = 'mensalidade';
    case Hora = 'hora';

    public function rotulo(): string
    {
        return match ($this) {
            self::Consulta => 'Consulta',
            self::Inicial => 'Inicial',
            self::Mensalidade => 'Mensalidade',
            self::Hora => 'Por hora',
        };
    }
}

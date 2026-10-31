<?php

namespace App\Enums;

/**
 * Quem é monitorado nos canais de publicação: um advogado (do escritório ou
 * de fora) ou uma sociedade de advogados.
 */
enum TipoOabMonitorada: string
{
    case Advogado = 'advogado';
    case Sociedade = 'sociedade';

    public function rotulo(): string
    {
        return match ($this) {
            self::Advogado => 'Advogado',
            self::Sociedade => 'Sociedade de advogados',
        };
    }
}

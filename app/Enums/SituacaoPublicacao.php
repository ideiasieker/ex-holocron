<?php

namespace App\Enums;

/**
 * Tratamento da publicação (núcleo D-104, D-105, D-108).
 */
enum SituacaoPublicacao: string
{
    case NaoTratada = 'nao_tratada';
    case Tratada = 'tratada';
    case Descartada = 'descartada';

    public function rotulo(): string
    {
        return match ($this) {
            self::NaoTratada => 'Não tratada',
            self::Tratada => 'Tratada',
            self::Descartada => 'Descartada',
        };
    }
}

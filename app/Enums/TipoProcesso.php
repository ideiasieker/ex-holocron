<?php

namespace App\Enums;

/**
 * Processo judicial (com número CNJ) ou extrajudicial (sem CNJ) (D-07, D-55).
 */
enum TipoProcesso: string
{
    case Judicial = 'judicial';
    case Extrajudicial = 'extrajudicial';

    public function rotulo(): string
    {
        return match ($this) {
            self::Judicial => 'Judicial',
            self::Extrajudicial => 'Extrajudicial',
        };
    }
}

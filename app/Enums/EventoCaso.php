<?php

namespace App\Enums;

/**
 * Tipos de evento do histórico do caso (D40).
 */
enum EventoCaso: string
{
    case Aberto = 'aberto';
    case ConvertidoEmProcesso = 'convertido_em_processo';

    public function rotulo(): string
    {
        return match ($this) {
            self::Aberto => 'Caso aberto',
            self::ConvertidoEmProcesso => 'Convertido em processo',
        };
    }
}

<?php

namespace App\Enums;

/**
 * Tipo da audiência (modelo de dados 1.0, seção 4.2).
 */
enum TipoAudiencia: string
{
    case Conciliacao = 'conciliacao';
    case Instrucao = 'instrucao';
    case Julgamento = 'julgamento';
    case Una = 'una';
    case Oitiva = 'oitiva';

    public function rotulo(): string
    {
        return match ($this) {
            self::Conciliacao => 'Conciliação',
            self::Instrucao => 'Instrução',
            self::Julgamento => 'Julgamento',
            self::Una => 'Una',
            self::Oitiva => 'Oitiva',
        };
    }
}

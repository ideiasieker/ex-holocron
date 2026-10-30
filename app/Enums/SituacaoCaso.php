<?php

namespace App\Enums;

/**
 * Situação do caso (D-75 e D-23b do núcleo; D39). Convertido: virou processo.
 */
enum SituacaoCaso: string
{
    case Aberto = 'aberto';
    case EmAndamento = 'em_andamento';
    case Concluido = 'concluido';
    case Arquivado = 'arquivado';
    case Convertido = 'convertido';

    public function rotulo(): string
    {
        return match ($this) {
            self::Aberto => 'Aberto',
            self::EmAndamento => 'Em andamento',
            self::Concluido => 'Concluído',
            self::Arquivado => 'Arquivado',
            self::Convertido => 'Convertido em processo',
        };
    }
}

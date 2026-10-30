<?php

namespace App\Enums;

/**
 * Situação do caso (núcleo D-75; D40). A conversão em processo não é
 * situação: fica no histórico do caso (caso_linha_tempo), com autor e data.
 */
enum SituacaoCaso: string
{
    case Aberto = 'aberto';
    case EmAndamento = 'em_andamento';
    case Concluido = 'concluido';
    case Arquivado = 'arquivado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Aberto => 'Aberto',
            self::EmAndamento => 'Em andamento',
            self::Concluido => 'Concluído',
            self::Arquivado => 'Arquivado',
        };
    }
}

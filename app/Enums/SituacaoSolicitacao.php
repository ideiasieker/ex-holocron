<?php

namespace App\Enums;

/**
 * Situação da solicitação de remarcação (núcleo D-85a; especificação 7.4).
 */
enum SituacaoSolicitacao: string
{
    case Pendente = 'pendente';
    case Aprovada = 'aprovada';
    case Recusada = 'recusada';

    public function rotulo(): string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::Aprovada => 'Aprovada',
            self::Recusada => 'Recusada',
        };
    }
}

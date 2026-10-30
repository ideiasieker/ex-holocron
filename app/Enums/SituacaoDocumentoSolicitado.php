<?php

namespace App\Enums;

/**
 * Situação dos documentos pedidos no atendimento (especificação 8.1).
 */
enum SituacaoDocumentoSolicitado: string
{
    case Solicitado = 'solicitado';
    case Recebido = 'recebido';
    case Pendente = 'pendente';

    public function rotulo(): string
    {
        return match ($this) {
            self::Solicitado => 'Solicitado',
            self::Recebido => 'Recebido',
            self::Pendente => 'Pendente',
        };
    }
}

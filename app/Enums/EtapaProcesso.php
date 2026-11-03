<?php

namespace App\Enums;

/**
 * Etapa do processo: Fazer (antes do protocolo, antigo caso), Em andamento (após o protocolo) e Concluído.
 */
enum EtapaProcesso: string
{
    case Fazer = 'fazer';
    case EmAndamento = 'em_andamento';
    case Concluido = 'concluido';

    public function rotulo(): string
    {
        return match ($this) {
            self::Fazer => 'Fazer',
            self::EmAndamento => 'Em andamento',
            self::Concluido => 'Concluído',
        };
    }
}

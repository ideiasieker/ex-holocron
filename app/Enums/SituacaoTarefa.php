<?php

namespace App\Enums;

/**
 * Situação da tarefa gravada (núcleo D-44; D06 revisada em 2026-11-03). Atrasada não é gravada:
 * é a tarefa pendente com data passada (Tarefa::estaAtrasada). Não há cancelamento.
 */
enum SituacaoTarefa: string
{
    case Pendente = 'pendente';
    case Feita = 'feita';
    case Concluida = 'concluida';

    public function rotulo(): string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::Feita => 'Feita',
            self::Concluida => 'Concluída',
        };
    }
}

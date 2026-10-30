<?php

namespace App\Enums;

/**
 * Motivo do bloqueio de honorários (D20; revisão 1.1, seção 5).
 */
enum MotivoBloqueio: string
{
    case TarefaAtrasada = 'tarefa_atrasada';
    case PrazoAtrasado = 'prazo_atrasado';

    public function rotulo(): string
    {
        return match ($this) {
            self::TarefaAtrasada => 'Tarefa atrasada',
            self::PrazoAtrasado => 'Prazo atrasado',
        };
    }
}

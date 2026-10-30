<?php

namespace App\Enums;

/**
 * Situação da tarefa (D06; núcleo D-44, D-45, D-52; D44). Cancelada é evento de negócio, não exclusão.
 */
enum SituacaoTarefa: string
{
    case Pendente = 'pendente';
    case EmAndamento = 'em_andamento';
    case Feita = 'feita';
    case Concluida = 'concluida';
    case Cancelada = 'cancelada';

    public function rotulo(): string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::EmAndamento => 'Em andamento',
            self::Feita => 'Feita',
            self::Concluida => 'Concluída',
            self::Cancelada => 'Cancelada',
        };
    }
}

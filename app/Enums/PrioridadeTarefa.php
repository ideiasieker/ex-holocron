<?php

namespace App\Enums;

/**
 * Prioridade da tarefa, obrigatória (núcleo D-47, D-48).
 */
enum PrioridadeTarefa: string
{
    case Baixa = 'baixa';
    case Media = 'media';
    case Alta = 'alta';
    case Urgente = 'urgente';

    /**
     * Classes do ícone de prioridade (círculo com "!"): roxo, vermelho, laranja e amarelo.
     */
    public function classesDoIcone(): string
    {
        return match ($this) {
            self::Urgente => 'bg-purple-700 text-superficie',
            self::Alta => 'bg-red-700 text-superficie',
            self::Media => 'bg-orange-500 text-superficie',
            self::Baixa => 'bg-yellow-400 text-titulo',
        };
    }

    public function rotulo(): string
    {
        return match ($this) {
            self::Baixa => 'Baixa',
            self::Media => 'Média',
            self::Alta => 'Alta',
            self::Urgente => 'Urgente',
        };
    }
}

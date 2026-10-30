<?php

namespace App\Enums;

/**
 * Revisão humana da sugestão (revisão 1.1, seção 7; núcleo D-106).
 */
enum SituacaoSugestao: string
{
    case Pendente = 'pendente';
    case Aceita = 'aceita';
    case Editada = 'editada';
    case Rejeitada = 'rejeitada';

    public function rotulo(): string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::Aceita => 'Aceita',
            self::Editada => 'Aceita com ajustes',
            self::Rejeitada => 'Descartada',
        };
    }
}

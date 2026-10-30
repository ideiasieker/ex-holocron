<?php

namespace App\Enums;

/**
 * O que a sugestão propõe (revisão 1.1, seção 7; núcleo D-106).
 */
enum TipoSugestao: string
{
    case Prazo = 'prazo';
    case Tarefa = 'tarefa';
    case Audiencia = 'audiencia';
    case Vinculo = 'vinculo';
    case Outro = 'outro';

    public function rotulo(): string
    {
        return match ($this) {
            self::Prazo => 'Prazo',
            self::Tarefa => 'Tarefa',
            self::Audiencia => 'Audiência',
            self::Vinculo => 'Vínculo com processo',
            self::Outro => 'Outro',
        };
    }
}

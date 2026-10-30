<?php

namespace App\Enums;

/**
 * Quem fez a sugestão (D15).
 */
enum OrigemSugestao: string
{
    case Ia = 'ia';
    case Workflow = 'workflow';

    public function rotulo(): string
    {
        return match ($this) {
            self::Ia => 'Inteligência artificial',
            self::Workflow => 'Fluxo automático',
        };
    }
}

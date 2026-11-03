<?php

namespace App\Enums;

/**
 * Como a tarefa nasceu (núcleo D-87; D10).
 */
enum OrigemTarefa: string
{
    case Manual = 'manual';
    case Inicial = 'inicial';
    case Workflow = 'workflow';

    public function rotulo(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Inicial => 'Inicial do processo',
            self::Workflow => 'Fluxo automático',
        };
    }
}

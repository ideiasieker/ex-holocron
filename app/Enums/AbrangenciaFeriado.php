<?php

namespace App\Enums;

/**
 * Abrangência do dia sem expediente (modelo de dados 1.0, seção 3.5).
 */
enum AbrangenciaFeriado: string
{
    case Nacional = 'nacional';
    case Estadual = 'estadual';
    case Municipal = 'municipal';
    case Tribunal = 'tribunal';

    public function rotulo(): string
    {
        return match ($this) {
            self::Nacional => 'Nacional',
            self::Estadual => 'Estadual',
            self::Municipal => 'Municipal',
            self::Tribunal => 'Só no tribunal',
        };
    }
}

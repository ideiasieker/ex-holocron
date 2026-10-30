<?php

namespace App\Enums;

/**
 * Modalidade da audiência (modelo de dados 1.0, seção 4.2; núcleo D-19).
 */
enum ModalidadeAudiencia: string
{
    case Presencial = 'presencial';
    case Remota = 'remota';
    case Hibrida = 'hibrida';

    public function rotulo(): string
    {
        return match ($this) {
            self::Presencial => 'Presencial',
            self::Remota => 'Remota',
            self::Hibrida => 'Híbrida',
        };
    }
}

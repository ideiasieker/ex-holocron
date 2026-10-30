<?php

namespace App\Enums;

/**
 * Direção do e-mail (D28).
 */
enum DirecaoEmail: string
{
    case Recebido = 'recebido';
    case Enviado = 'enviado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Recebido => 'Recebido',
            self::Enviado => 'Enviado',
        };
    }
}

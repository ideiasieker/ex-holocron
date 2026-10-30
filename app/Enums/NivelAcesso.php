<?php

namespace App\Enums;

/**
 * Nível de acesso de caso e processo (D-57, D-66, D-70). Exceção ao regime aberto.
 */
enum NivelAcesso: string
{
    case Publico = 'publico';
    case Privado = 'privado';
    case Equipe = 'equipe';

    public function rotulo(): string
    {
        return match ($this) {
            self::Publico => 'Público',
            self::Privado => 'Privado',
            self::Equipe => 'Por equipe',
        };
    }
}

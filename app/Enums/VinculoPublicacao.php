<?php

namespace App\Enums;

/**
 * Vínculo da publicação com processo (modelo 1.0, seção 3.6). Pendente: chegou sem processo cadastrado.
 */
enum VinculoPublicacao: string
{
    case Pendente = 'pendente';
    case Vinculada = 'vinculada';

    public function rotulo(): string
    {
        return match ($this) {
            self::Pendente => 'Sem processo',
            self::Vinculada => 'Vinculada a processo',
        };
    }
}

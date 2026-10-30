<?php

namespace App\Enums;

/**
 * Por que o acesso foi registrado (núcleo D-66, D-67; D26).
 */
enum MotivoAcesso: string
{
    case ProcessoPrivado = 'processo_privado';
    case SegredoJustica = 'segredo_justica';
    case EmailAlheio = 'email_alheio';

    public function rotulo(): string
    {
        return match ($this) {
            self::ProcessoPrivado => 'Processo privado',
            self::SegredoJustica => 'Segredo de justiça',
            self::EmailAlheio => 'E-mail de outro usuário',
        };
    }
}

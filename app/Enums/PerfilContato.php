<?php

namespace App\Enums;

/**
 * Perfil do contato (D-93, D-94). Todo cadastro começa como Contato e passa
 * a Cliente ao ser vinculado como cliente a um caso ou processo (D37).
 */
enum PerfilContato: string
{
    case Contato = 'contato';
    case Cliente = 'cliente';

    public function rotulo(): string
    {
        return match ($this) {
            self::Contato => 'Contato',
            self::Cliente => 'Cliente',
        };
    }
}

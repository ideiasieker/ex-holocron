<?php

namespace App\Enums;

/**
 * Eixo "ação" das permissões. "Acessar" é o eixo "módulo": pode entrar e ver.
 */
enum AcaoPermissao: string
{
    case Acessar = 'acessar';
    case Criar = 'criar';
    case Editar = 'editar';
    case Excluir = 'excluir';

    public function rotulo(): string
    {
        return match ($this) {
            self::Acessar => 'Acessar',
            self::Criar => 'Criar',
            self::Editar => 'Editar',
            self::Excluir => 'Excluir',
        };
    }
}

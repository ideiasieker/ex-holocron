<?php

namespace App\Enums;

/**
 * Tipo da etiqueta, como no Astrea: área, pasta ou escritório, pessoa e equipe.
 * É só classificação para a lista de etiquetas; não muda o que a etiqueta marca.
 */
enum TipoEtiqueta: string
{
    case Geral = 'geral';
    case Area = 'area';
    case Pasta = 'pasta';
    case Pessoa = 'pessoa';
    case Equipe = 'equipe';

    public function rotulo(): string
    {
        return match ($this) {
            self::Geral => 'Geral',
            self::Area => 'Área',
            self::Pasta => 'Pasta ou escritório',
            self::Pessoa => 'Pessoa',
            self::Equipe => 'Equipe',
        };
    }
}

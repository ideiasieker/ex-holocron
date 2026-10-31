<?php

namespace App\Enums;

/**
 * Fonte da publicação (modelo de dados 1.0, seção 3.2; núcleo D-103).
 */
enum FontePublicacao: string
{
    case Djen = 'djen';
    case Datajud = 'datajud';
    case MuralTse = 'mural_tse';
    case ConsultaPje = 'consulta_pje';
    case Manual = 'manual';
    case Astrea = 'astrea';

    public function rotulo(): string
    {
        return match ($this) {
            self::Djen => 'DJEN (Comunica)',
            self::Datajud => 'DataJud',
            self::MuralTse => 'Mural do TSE',
            self::ConsultaPje => 'Consulta PJe',
            self::Manual => 'Manual',
            self::Astrea => 'Astrea (importado)',
        };
    }
}

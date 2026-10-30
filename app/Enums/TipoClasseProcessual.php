<?php

namespace App\Enums;

/**
 * Tipo da classe processual (modelo de dados 1.0, seção 2.2).
 */
enum TipoClasseProcessual: string
{
    case Judicial = 'judicial';
    case Administrativa = 'administrativa';
}

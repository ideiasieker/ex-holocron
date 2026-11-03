<?php

namespace App\Enums;

/**
 * Instância do processo (modelo de dados 1.0, seção 2.1).
 */
enum InstanciaProcesso: string
{
    case PrimeiroGrau = '1grau';
    case SegundoGrau = '2grau';
    case Superior = 'superior';
    case Supremo = 'supremo';
    case Administrativo = 'administrativo';

    public function rotulo(): string
    {
        return match ($this) {
            self::PrimeiroGrau => '1º grau',
            self::SegundoGrau => '2º grau',
            self::Superior => 'Tribunal superior',
            self::Supremo => 'Supremo',
            self::Administrativo => 'Administrativo',
        };
    }
}

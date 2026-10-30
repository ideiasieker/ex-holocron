<?php

namespace App\Enums;

/**
 * Situação da linha do rateio (revisão 1.1, seção 4; D20, D22).
 */
enum SituacaoRateio: string
{
    case Previsto = 'previsto';
    case Retido = 'retido';
    case Liberado = 'liberado';
    case Pago = 'pago';

    public function rotulo(): string
    {
        return match ($this) {
            self::Previsto => 'Previsto',
            self::Retido => 'Retido',
            self::Liberado => 'Liberado',
            self::Pago => 'Pago',
        };
    }
}

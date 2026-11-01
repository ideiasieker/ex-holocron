<?php

namespace App\Enums;

/**
 * Escopo da regra de rateio (D12). Não existem escopos cliente ou usuário.
 */
enum EscopoRegraRateio: string
{
    case Caso = 'caso';
    case Processo = 'processo';
    case Area = 'area';
    case Caixa = 'caixa';
    case Global = 'global';

    public function rotulo(): string
    {
        return match ($this) {
            self::Caso => 'Caso',
            self::Processo => 'Processo',
            self::Area => 'Área',
            self::Caixa => 'Caixa',
            self::Global => 'Global',
        };
    }
}

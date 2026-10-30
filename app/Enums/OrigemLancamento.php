<?php

namespace App\Enums;

/**
 * Origem do lançamento (modelo de dados 1.0, seção 5.2).
 */
enum OrigemLancamento: string
{
    case Manual = 'manual';
    case WebhookMercadoPago = 'webhook_mercadopago';
    case Importacao = 'importacao';

    public function rotulo(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::WebhookMercadoPago => 'Mercado Pago',
            self::Importacao => 'Importação',
        };
    }
}

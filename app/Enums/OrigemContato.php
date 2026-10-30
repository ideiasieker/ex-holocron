<?php

namespace App\Enums;

/**
 * Como o contato chegou ao escritório (modelo de dados 1.0, seção 4.3).
 * Na indicação, o contato que indicou fica em indicado_por_id (D-29).
 */
enum OrigemContato: string
{
    case Site = 'site';
    case Whatsapp = 'whatsapp';
    case Indicacao = 'indicacao';
    case Manual = 'manual';

    public function rotulo(): string
    {
        return match ($this) {
            self::Site => 'Site',
            self::Whatsapp => 'WhatsApp',
            self::Indicacao => 'Indicação',
            self::Manual => 'Manual',
        };
    }
}

<?php

namespace App\Enums;

/**
 * Beneficiário do rateio: usuário ou contato externo, como quem indicou
 * (D11). "Escritório" é o caixa da Djuric Advocacia, que recebe os centavos
 * que sobram da divisão (D52).
 */
enum TipoBeneficiario: string
{
    case Usuario = 'usuario';
    case Contato = 'contato';
    case Escritorio = 'escritorio';

    public function rotulo(): string
    {
        return match ($this) {
            self::Usuario => 'Usuário',
            self::Contato => 'Contato',
            self::Escritorio => 'Caixa do escritório',
        };
    }
}

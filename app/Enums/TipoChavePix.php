<?php

namespace App\Enums;

/**
 * Tipo da chave Pix, usado para validar a chave (especificação 8.7).
 */
enum TipoChavePix: string
{
    case CpfCnpj = 'cpf_cnpj';
    case Email = 'email';
    case Telefone = 'telefone';
    case Aleatoria = 'aleatoria';

    public function rotulo(): string
    {
        return match ($this) {
            self::CpfCnpj => 'CPF ou CNPJ',
            self::Email => 'E-mail',
            self::Telefone => 'Telefone',
            self::Aleatoria => 'Chave aleatória',
        };
    }
}

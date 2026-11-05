<?php

namespace App\Support;

use App\Models\EscritorioDados;

/**
 * Datas de pagamento de honorários e comissões, editáveis em Configurações › Financeiro.
 * Salário dia 10; comissão dia 15; excedente de comissões no último dia do mês.
 */
class DatasPagamento
{
    public const PADRAO = [
        'salario' => 10,
        'comissao' => 15,
        'excedente_comissao' => 'ultimo',
    ];

    /**
     * @return array{salario: int, comissao: int, excedente_comissao: int|string}
     */
    public static function atuais(): array
    {
        $salvos = EscritorioDados::atual()->datas_pagamento ?? [];

        return [
            'salario' => (int) ($salvos['salario'] ?? self::PADRAO['salario']),
            'comissao' => (int) ($salvos['comissao'] ?? self::PADRAO['comissao']),
            'excedente_comissao' => $salvos['excedente_comissao'] ?? self::PADRAO['excedente_comissao'],
        ];
    }

    /**
     * @param  array{salario: int, comissao: int, excedente_comissao: int|string}  $datas
     */
    public static function salvar(array $datas): void
    {
        $escritorio = EscritorioDados::atual();
        $escritorio->datas_pagamento = $datas;
        $escritorio->save();
    }
}

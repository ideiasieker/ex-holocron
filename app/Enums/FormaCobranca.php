<?php

namespace App\Enums;

/**
 * Forma de pagamento: como o honorário foi combinado (Fase 3). Diferente do meio (cartão, Pix, boleto).
 */
enum FormaCobranca: string
{
    case Inicial = 'inicial';
    case InicialParcelamento = 'inicial_parcelamento';
    case InicialExito = 'inicial_exito';
    case SemInicialExito = 'sem_inicial_exito';
    case Avista = 'avista';
    case ProBono = 'probono';

    public function rotulo(): string
    {
        return match ($this) {
            self::Inicial => 'Inicial',
            self::InicialParcelamento => 'Inicial + parcelamento',
            self::InicialExito => 'Inicial + % de êxito',
            self::SemInicialExito => 'Sem inicial + % de êxito',
            self::Avista => 'Pagamento à vista',
            self::ProBono => 'Sem cobrança de honorários (pro bono)',
        };
    }

    /** Pro bono não gera lançamento de honorário. */
    public function geraHonorario(): bool
    {
        return $this !== self::ProBono;
    }

    /** Êxito: o percentual sobre o valor executado vira lançamento só depois do mandado (D-êxito). */
    public function temExito(): bool
    {
        return in_array($this, [self::InicialExito, self::SemInicialExito], true);
    }

    /** Parcelamento: entrada e parcelas com valor e vencimento fixo, tabelados no contrato. */
    public function temParcelamento(): bool
    {
        return $this === self::InicialParcelamento;
    }
}

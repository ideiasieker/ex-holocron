<?php

namespace App\Enums;

/**
 * Situação do lançamento (modelo 1.0, seção 5.2; núcleo D-114). Pagamento informado aguarda aprovação do administrador.
 */
enum SituacaoLancamento: string
{
    case Previsto = 'previsto';
    case PagamentoInformado = 'pagamento_informado';
    case Pago = 'pago';
    case Atrasado = 'atrasado';
    case Cancelado = 'cancelado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Previsto => 'Previsto',
            self::PagamentoInformado => 'Pagamento informado',
            self::Pago => 'Pago',
            self::Atrasado => 'Atrasado',
            self::Cancelado => 'Cancelado',
        };
    }
}

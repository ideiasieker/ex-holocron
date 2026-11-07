<?php

namespace App\Enums;

/**
 * Situação do processo (modelo de dados 1.0, seção 2.1).
 */
enum SituacaoProcesso: string
{
    case Ativo = 'ativo';
    case Arquivado = 'arquivado';
    case Encerrado = 'encerrado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Ativo => 'Ativo',
            self::Arquivado => 'Arquivado',
            self::Encerrado => 'Encerrado',
        };
    }
}

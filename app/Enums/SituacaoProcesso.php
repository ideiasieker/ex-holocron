<?php

namespace App\Enums;

/**
 * Situação do processo (modelo de dados 1.0, seção 2.1).
 */
enum SituacaoProcesso: string
{
    case Ativo = 'ativo';
    case Suspenso = 'suspenso';
    case Arquivado = 'arquivado';
    case Encerrado = 'encerrado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Ativo => 'Ativo',
            self::Suspenso => 'Suspenso',
            self::Arquivado => 'Arquivado',
            self::Encerrado => 'Encerrado',
        };
    }
}

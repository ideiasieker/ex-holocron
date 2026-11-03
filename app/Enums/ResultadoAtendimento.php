<?php

namespace App\Enums;

/**
 * Resultado do atendimento, opcional (D-82).
 */
enum ResultadoAtendimento: string
{
    case CasoAberto = 'caso_aberto';
    case OrientacaoDada = 'orientacao_dada';
    case Encaminhado = 'encaminhado';
    case SemInteresse = 'sem_interesse';
    case Outro = 'outro';

    public function rotulo(): string
    {
        return match ($this) {
            self::CasoAberto => 'Processo aberto',
            self::OrientacaoDada => 'Orientação dada',
            self::Encaminhado => 'Encaminhado',
            self::SemInteresse => 'Sem interesse',
            self::Outro => 'Outro',
        };
    }
}

<?php

namespace App\Enums;

/**
 * Ações de um fluxo (revisão 1.1, seção 7; D47). Prazo nunca é criado direto: vira sugestão para uma pessoa confirmar (D15).
 */
enum TipoAcaoWorkflow: string
{
    case CriarTarefa = 'criar_tarefa';
    case SugerirPrazo = 'sugerir_prazo';
    case Notificar = 'notificar';

    public function rotulo(): string
    {
        return match ($this) {
            self::CriarTarefa => 'Criar tarefa',
            self::SugerirPrazo => 'Sugerir prazo',
            self::Notificar => 'Notificar',
        };
    }
}

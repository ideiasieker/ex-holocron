<?php

namespace App\Enums;

/**
 * Grupos de fluxos de tarefas em Configurações (especificação, seção 5).
 */
enum GrupoWorkflow: string
{
    case Atendimento = 'atendimento';
    case Financeiro = 'financeiro';
    case Juridico = 'juridico';
    case Cliente = 'cliente';

    public function rotulo(): string
    {
        return match ($this) {
            self::Atendimento => 'Atendimento',
            self::Financeiro => 'Financeiro',
            self::Juridico => 'Jurídico',
            self::Cliente => 'Cliente',
        };
    }
}

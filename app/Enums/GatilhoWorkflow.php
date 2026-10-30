<?php

namespace App\Enums;

/**
 * Eventos que disparam fluxos de tarefas (D10; núcleo D-63b).
 */
enum GatilhoWorkflow: string
{
    case PropostaAceita = 'proposta_aceita';
    case CasoAberto = 'caso_aberto';
    case CasoConvertido = 'caso_convertido';
    case ProcessoCriado = 'processo_criado';
    case PublicacaoRecebida = 'publicacao_recebida';
    case AudienciaDesignada = 'audiencia_designada';
    case TarefaConcluida = 'tarefa_concluida';

    public function rotulo(): string
    {
        return match ($this) {
            self::PropostaAceita => 'Proposta aceita',
            self::CasoAberto => 'Caso aberto',
            self::CasoConvertido => 'Caso convertido em processo',
            self::ProcessoCriado => 'Processo cadastrado',
            self::PublicacaoRecebida => 'Publicação recebida',
            self::AudienciaDesignada => 'Audiência designada',
            self::TarefaConcluida => 'Tarefa concluída',
        };
    }
}

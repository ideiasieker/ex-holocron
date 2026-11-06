<?php

namespace App\Enums;

/**
 * Tipos de evento do histórico do caso (D40).
 */
enum EventoCaso: string
{
    case Aberto = 'aberto';
    case SituacaoAlterada = 'situacao_alterada';
    case ContatoVinculado = 'contato_vinculado';
    case ContatoDesvinculado = 'contato_desvinculado';
    case ConvertidoEmProcesso = 'convertido_em_processo';
    case Historico = 'historico';
    case Aceite = 'aceite';
    case Protocolado = 'protocolado';
    case VoltouACaso = 'voltou_a_caso';
    case TarefaCriada = 'tarefa_criada';
    case EventoAgenda = 'evento_agenda';
    case Distribuicao = 'distribuicao';

    public function rotulo(): string
    {
        return match ($this) {
            self::Historico => 'Histórico (Astrea)',
            self::Aberto => 'Caso aberto',
            self::SituacaoAlterada => 'Situação alterada',
            self::ContatoVinculado => 'Envolvido incluído',
            self::ContatoDesvinculado => 'Envolvido retirado',
            self::ConvertidoEmProcesso => 'Convertido em processo',
            self::Aceite => 'Proposta aceita',
            self::Protocolado => 'Transformado em processo',
            self::VoltouACaso => 'Transformado em caso',
            self::TarefaCriada => 'Tarefa criada',
            self::EventoAgenda => 'Evento na agenda',
            self::Distribuicao => 'Distribuição',
        };
    }
}

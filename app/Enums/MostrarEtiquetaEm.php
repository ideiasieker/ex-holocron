<?php

namespace App\Enums;

use App\Models\Atendimento;
use App\Models\Audiencia;
use App\Models\Caso;
use App\Models\Contato;
use App\Models\Evento;
use App\Models\Prazo;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Models\Tarefa;
use Illuminate\Database\Eloquent\Model;

/**
 * Onde uma etiqueta pode ser usada, como em "Mostrar em" do Astrea.
 * Etiqueta sem lista (null) vale para todos os tipos.
 */
enum MostrarEtiquetaEm: string
{
    case Processo = 'processo';
    case Publicacao = 'publicacao';
    case Contato = 'contato';
    case Tarefa = 'tarefa';
    case Evento = 'evento';
    case HistoricoManual = 'historico_manual';
    case AndamentoAutomatico = 'andamento_automatico';
    case Prazo = 'prazo';
    case Audiencia = 'audiencia';
    case Atendimento = 'atendimento';

    public function rotulo(): string
    {
        return match ($this) {
            self::Processo => 'Processos e casos',
            self::Atendimento => 'Atendimento',
            self::Publicacao => 'Publicação',
            self::Contato => 'Contato',
            self::Tarefa => 'Tarefa',
            self::Evento => 'Evento',
            self::HistoricoManual => 'Histórico manual',
            self::AndamentoAutomatico => 'Andamento automático',
            self::Prazo => 'Prazo',
            self::Audiencia => 'Audiência',
        };
    }

    /**
     * Tipo de "Mostrar em" correspondente ao registro, quando o registro aceita etiquetas.
     */
    public static function deRegistro(Model $registro): ?self
    {
        return match (true) {
            $registro instanceof Processo, $registro instanceof Caso => self::Processo,
            $registro instanceof Atendimento => self::Atendimento,
            $registro instanceof Publicacao => self::Publicacao,
            $registro instanceof Contato => self::Contato,
            $registro instanceof Tarefa => self::Tarefa,
            $registro instanceof Evento => self::Evento,
            $registro instanceof Prazo => self::Prazo,
            $registro instanceof Audiencia => self::Audiencia,
            default => null,
        };
    }
}

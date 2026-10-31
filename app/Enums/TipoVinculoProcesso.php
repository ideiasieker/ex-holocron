<?php

namespace App\Enums;

/**
 * Tipo do vínculo entre processos (especificação 8.1).
 */
enum TipoVinculoProcesso: string
{
    case Recurso = 'recurso';
    case Desdobramento = 'desdobramento';
    case Apenso = 'apenso';

    public function rotulo(): string
    {
        return match ($this) {
            self::Recurso => 'Recurso',
            self::Desdobramento => 'Desdobramento',
            self::Apenso => 'Apenso',
        };
    }

    public function ajuda(): string
    {
        return match ($this) {
            self::Recurso => 'Recurso com número próprio, como o agravo de instrumento. O recurso nos próprios autos mantém o número e entra como andamento.',
            self::Desdobramento => 'Processo derivado, com número próprio: incidente, cumprimento de sentença, embargos, processo desmembrado.',
            self::Apenso => 'Processo que tramita junto do principal.',
        };
    }
}

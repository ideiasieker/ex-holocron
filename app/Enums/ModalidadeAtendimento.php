<?php

namespace App\Enums;

/**
 * Modalidade do atendimento (D-79). Padrão presencial.
 */
enum ModalidadeAtendimento: string
{
    case Presencial = 'presencial';
    case Virtual = 'virtual';

    public function rotulo(): string
    {
        return match ($this) {
            self::Presencial => 'Presencial',
            self::Virtual => 'Virtual',
        };
    }
}

<?php

namespace App\Enums;

/**
 * Os seis papéis do sistema (contexto v0.2, seção 7.1). A matriz de
 * permissões por módulo, ação e registro entra na tarefa C4.
 */
enum Perfil: string
{
    case Administrador = 'administrador';
    case AdvogadoPrincipal = 'advogado_principal';
    case Advogado = 'advogado';
    case Estagiario = 'estagiario';
    case Financeiro = 'financeiro';
    case Atendimento = 'atendimento';

    public function rotulo(): string
    {
        return match ($this) {
            self::Administrador => 'Administrador',
            self::AdvogadoPrincipal => 'Advogado Principal',
            self::Advogado => 'Advogado',
            self::Estagiario => 'Estagiário',
            self::Financeiro => 'Financeiro',
            self::Atendimento => 'Atendimento',
        };
    }
}

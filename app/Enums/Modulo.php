<?php

namespace App\Enums;

/**
 * Módulos do sistema para o eixo "módulo" das permissões (contexto v0.2,
 * seção 7.1). Abertos: todos os papéis entram. Restritos: só quem a matriz
 * de permissões libera.
 */
enum Modulo: string
{
    case Agenda = 'agenda';
    case Contatos = 'contatos';
    case Tarefas = 'tarefas';
    case Contratos = 'contratos';
    case Procuracoes = 'procuracoes';
    case Modelos = 'modelos';
    case Atendimento = 'atendimento';
    case Casos = 'casos';
    case Clientes = 'clientes';
    case Processos = 'processos';
    case Publicacoes = 'publicacoes';
    case PrazosAudiencias = 'prazos_audiencias';
    case BuscaProcessual = 'busca_processual';
    case Timesheet = 'timesheet';
    case Financeiro = 'financeiro';
    case Documentos = 'documentos';
    case Relatorios = 'relatorios';
    case RelatoriosFinanceiros = 'relatorios_financeiros';
    case Configuracoes = 'configuracoes';
    case Auditoria = 'auditoria';
    case Backup = 'backup';

    public function restrito(): bool
    {
        return in_array($this, [
            self::Financeiro,
            self::Documentos,
            self::Relatorios,
            self::RelatoriosFinanceiros,
            self::Configuracoes,
            self::Auditoria,
            self::Backup,
        ], true);
    }

    public function rotulo(): string
    {
        return match ($this) {
            self::Agenda => 'Agenda',
            self::Contatos => 'Contatos',
            self::Tarefas => 'Tarefas',
            self::Contratos => 'Contratos',
            self::Procuracoes => 'Procurações',
            self::Modelos => 'Modelos',
            self::Atendimento => 'Atendimento',
            self::Casos => 'Casos',
            self::Clientes => 'Clientes',
            self::Processos => 'Processos',
            self::Publicacoes => 'Publicações',
            self::PrazosAudiencias => 'Prazos e Audiências',
            self::BuscaProcessual => 'Busca Processual',
            self::Timesheet => 'Timesheet',
            self::Financeiro => 'Financeiro',
            self::Documentos => 'Documentos',
            self::Relatorios => 'Relatórios',
            self::RelatoriosFinanceiros => 'Relatórios financeiros',
            self::Configuracoes => 'Configurações',
            self::Auditoria => 'Auditoria',
            self::Backup => 'Backup',
        };
    }
}

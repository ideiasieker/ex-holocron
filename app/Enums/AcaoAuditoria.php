<?php

namespace App\Enums;

/**
 * Ações registradas na auditoria (D14, modelo de dados 1.1 seção 6,
 * decisões complementares D26 a D28).
 */
enum AcaoAuditoria: string
{
    case Criar = 'criar';
    case Editar = 'editar';
    case Excluir = 'excluir';
    case Restaurar = 'restaurar';
    case VisualizarSigiloso = 'visualizar_sigiloso';
    case VisualizarEmailAlheio = 'visualizar_email_alheio';
    case Exportar = 'exportar';
    case Login = 'login';
    case Logout = 'logout';
    case TentativaFalha = 'tentativa_falha';
    case Aprovar = 'aprovar';
    case LiberarBloqueio = 'liberar_bloqueio';
    case EnviarEmail = 'enviar_email';
    case GerarCodigoTotp = 'gerar_codigo_totp';
    case CompartilharTotp = 'compartilhar_totp';
    case RemoverCompartilhamentoTotp = 'remover_compartilhamento_totp';
    case CopiarCodigoTotp = 'copiar_codigo_totp';
}

<?php

namespace App\Listeners;

use App\Enums\AcaoAuditoria;
use App\Services\Auditoria;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

/**
 * Registra login, logout e tentativa falha na auditoria (D14).
 */
class AuditarAutenticacao
{
    public function __construct(private Auditoria $auditoria) {}

    public function handleLogin(Login $evento): void
    {
        $usuarioId = (int) $evento->user->getAuthIdentifier();

        $this->auditoria->registrar(
            acao: AcaoAuditoria::Login,
            entidade: 'users',
            entidadeId: $usuarioId,
            usuarioId: $usuarioId,
        );
    }

    public function handleLogout(Logout $evento): void
    {
        $usuarioId = $evento->user ? (int) $evento->user->getAuthIdentifier() : null;

        $this->auditoria->registrar(
            acao: AcaoAuditoria::Logout,
            entidade: 'users',
            entidadeId: $usuarioId,
            usuarioId: $usuarioId,
        );
    }

    /**
     * O usuário pode não existir (e-mail errado): guarda o e-mail digitado.
     */
    public function handleFailed(Failed $evento): void
    {
        $usuarioId = $evento->user ? (int) $evento->user->getAuthIdentifier() : null;

        $this->auditoria->registrar(
            acao: AcaoAuditoria::TentativaFalha,
            entidade: 'users',
            entidadeId: $usuarioId,
            usuarioId: $usuarioId,
            emailInformado: $evento->credentials['email'] ?? null,
        );
    }
}

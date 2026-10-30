<?php

namespace App\Listeners;

use App\Enums\AcaoAuditoria;
use App\Services\Auditoria;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;

/**
 * Registra login, logout, tentativa falha e redefinição de senha na
 * auditoria (D14).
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

    /**
     * A senha é campo oculto e fica fora do diff do model: registra só o fato.
     */
    public function handlePasswordReset(PasswordReset $evento): void
    {
        $usuarioId = (int) $evento->user->getAuthIdentifier();

        $this->auditoria->registrar(
            acao: AcaoAuditoria::Editar,
            entidade: 'users',
            entidadeId: $usuarioId,
            entidadeCodigoPublico: $evento->user->codigo_publico ?? null,
            dadosDepois: ['senha' => 'redefinida'],
            usuarioId: $usuarioId,
        );
    }
}

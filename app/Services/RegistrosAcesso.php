<?php

namespace App\Services;

use App\Enums\AcaoAuditoria;
use App\Enums\MotivoAcesso;
use App\Models\Caso;
use App\Models\EmailSincronizado;
use App\Models\Processo;
use App\Models\RegistroAcesso;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Abertura de registros protegidos (núcleo D-66, D-67; D26):
 *
 * - Caso ou processo privado, por equipe ou em segredo de justiça: só quem
 *   pode ver abre, e cada acesso ao conteúdo fica registrado.
 * - E-mail de outro usuário: só o administrador abre, com registro.
 *
 * Cada acesso vai para registros_acesso e para a auditoria.
 */
class RegistrosAcesso
{
    public function __construct(private Auditoria $auditoria) {}

    /**
     * Confere a permissão e registra o acesso quando o registro é protegido.
     *
     * @throws AuthorizationException
     */
    public function abrir(Model $registro, User $usuario): void
    {
        if (Gate::forUser($usuario)->denies('ver-registro', $registro)) {
            throw new AuthorizationException('Você não tem acesso a este registro.');
        }

        $motivo = $this->motivo($registro, $usuario);

        if ($motivo === null) {
            return;
        }

        RegistroAcesso::create([
            'usuario_id' => $usuario->id,
            'referencia_type' => $registro->getMorphClass(),
            'referencia_id' => $registro->getKey(),
            'motivo' => $motivo,
            'ip' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'acessado_em' => now(),
        ]);

        $this->auditoria->registrar(
            acao: $motivo === MotivoAcesso::EmailAlheio ? AcaoAuditoria::VisualizarEmailAlheio : AcaoAuditoria::VisualizarSigiloso,
            entidade: $registro->getTable(),
            entidadeId: $registro->getKey(),
            entidadeCodigoPublico: $registro->codigo_publico ?? null,
            usuarioId: $usuario->id,
        );
    }

    private function motivo(Model $registro, User $usuario): ?MotivoAcesso
    {
        if ($registro instanceof EmailSincronizado) {
            return $registro->eDoUsuario($usuario) ? null : MotivoAcesso::EmailAlheio;
        }

        if ($registro instanceof Processo && $registro->segredo_justica) {
            return MotivoAcesso::SegredoJustica;
        }

        if (($registro instanceof Processo || $registro instanceof Caso) && $registro->acessoRestrito()) {
            return MotivoAcesso::ProcessoPrivado;
        }

        return null;
    }
}

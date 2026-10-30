<?php

namespace App\Services;

use App\Enums\AcaoAuditoria;
use App\Enums\SituacaoSolicitacao;
use App\Models\SolicitacaoExclusao;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use LogicException;

/**
 * Exclusão definitiva (hard delete) só com aprovação do administrador
 * (contexto v0.2, seção 7.3; CLAUDE.md). Qualquer usuário pede, com motivo;
 * a solicitação guarda uma cópia dos dados. Aprovada, o registro é apagado
 * de vez e a aprovação vai para a auditoria. Fora deste serviço, a exclusão
 * definitiva é recusada pelo trait RegistraExclusao.
 */
class ExclusoesDefinitivas
{
    private static bool $autorizada = false;

    public function __construct(private Auditoria $auditoria) {}

    public static function autorizada(): bool
    {
        return self::$autorizada;
    }

    public function solicitar(Model $registro, string $motivo, User $solicitante): SolicitacaoExclusao
    {
        if (trim($motivo) === '') {
            throw new LogicException('Informe o motivo da exclusão definitiva.');
        }

        $pendente = SolicitacaoExclusao::query()
            ->where('referencia_type', $registro->getMorphClass())
            ->where('referencia_id', $registro->getKey())
            ->where('situacao', SituacaoSolicitacao::Pendente)
            ->exists();

        if ($pendente) {
            throw new LogicException('Já existe um pedido de exclusão definitiva pendente para este registro.');
        }

        return SolicitacaoExclusao::create([
            'referencia_type' => $registro->getMorphClass(),
            'referencia_id' => $registro->getKey(),
            'dados_registro' => collect($registro->getAttributes())->except($registro->getHidden())->all(),
            'motivo' => $motivo,
            'solicitante_id' => $solicitante->id,
            'situacao' => SituacaoSolicitacao::Pendente,
        ]);
    }

    /**
     * @throws AuthorizationException
     */
    public function decidir(SolicitacaoExclusao $solicitacao, bool $aprovar, User $administrador, ?string $observacao = null): SolicitacaoExclusao
    {
        if (Gate::forUser($administrador)->denies('aprovar-exclusao-definitiva')) {
            throw new AuthorizationException('Só o administrador aprova exclusão definitiva.');
        }

        if ($solicitacao->situacao !== SituacaoSolicitacao::Pendente) {
            throw new LogicException('Esta solicitação já foi decidida.');
        }

        return DB::transaction(function () use ($solicitacao, $aprovar, $administrador, $observacao): SolicitacaoExclusao {
            $solicitacao->update([
                'situacao' => $aprovar ? SituacaoSolicitacao::Aprovada : SituacaoSolicitacao::Recusada,
                'decidido_por' => $administrador->id,
                'decidido_em' => now(),
                'observacao_decisao' => $observacao,
            ]);

            $this->auditoria->registrar(
                acao: AcaoAuditoria::Aprovar,
                entidade: 'solicitacoes_exclusao',
                entidadeId: $solicitacao->id,
                dadosDepois: [
                    'decisao' => $solicitacao->situacao->value,
                    'registro' => $solicitacao->referencia_type.'#'.$solicitacao->referencia_id,
                ],
            );

            if ($aprovar) {
                $registro = $solicitacao->referencia;

                if ($registro === null) {
                    throw new LogicException('O registro não existe mais.');
                }

                self::$autorizada = true;

                try {
                    $registro->forceDelete();
                } finally {
                    self::$autorizada = false;
                }
            }

            return $solicitacao;
        });
    }
}

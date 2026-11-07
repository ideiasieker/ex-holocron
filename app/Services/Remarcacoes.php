<?php

namespace App\Services;

use App\Enums\AcaoAuditoria;
use App\Enums\Perfil;
use App\Enums\SituacaoAudiencia;
use App\Enums\SituacaoSolicitacao;
use App\Models\Audiencia;
use App\Models\Prazo;
use App\Models\SolicitacaoRemarcacao;
use App\Models\User;
use App\Notifications\Aviso;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use LogicException;

/**
 * Remarcação de prazo ou audiência (núcleo D-85a; especificação 7.4):
 * qualquer usuário pede, com motivo; só Administrador ou Advogado Principal
 * decide. A decisão vai para a auditoria como "aprovar".
 *
 * - Prazo aprovado: nova versão no histórico (D08).
 * - Audiência aprovada: a atual fica "redesignada" e nasce uma nova, ligada
 *   a ela, com os mesmos responsáveis.
 */
class Remarcacoes
{
    public function __construct(
        private Prazos $prazos,
        private Auditoria $auditoria,
    ) {}

    /**
     * @param  array<string, mixed>  $dadosPropostos
     */
    public function solicitar(Prazo|Audiencia $referencia, array $dadosPropostos, string $motivo, User $solicitante): SolicitacaoRemarcacao
    {
        if (trim($motivo) === '') {
            throw new LogicException('Informe o motivo da remarcação.');
        }

        $campos = $referencia instanceof Prazo ? [...Prazo::CAMPOS_VERSIONADOS, 'responsaveis'] : Audiencia::CAMPOS_REMARCAVEIS;

        return $referencia->solicitacoes()->create([
            'dados_propostos' => array_intersect_key($dadosPropostos, array_flip($campos)),
            'motivo' => $motivo,
            'solicitante_id' => $solicitante->id,
            'situacao' => SituacaoSolicitacao::Pendente,
        ]);
    }

    /**
     * Quem decide (Administrador ou Advogado Principal) remarca direto: o
     * pedido e a aprovação ficam registrados juntos (núcleo D-85a).
     *
     * @param  array<string, mixed>  $dadosPropostos
     */
    public function remarcarDireto(Prazo|Audiencia $referencia, array $dadosPropostos, string $motivo, User $decisor): SolicitacaoRemarcacao
    {
        if (Gate::forUser($decisor)->denies('aprovar-remarcacao')) {
            throw new AuthorizationException('Só Administrador ou Advogado Principal remarca (núcleo D-85a). Faça um pedido de remarcação.');
        }

        return DB::transaction(fn (): SolicitacaoRemarcacao => $this->decidir(
            $this->solicitar($referencia, $dadosPropostos, $motivo, $decisor),
            true,
            $decisor,
            'Remarcação feita direto por quem decide.',
        ));
    }

    /**
     * Pedido de remarcação: avisa quem decide.
     *
     * @param  array<string, mixed>  $dadosPropostos
     */
    public function pedir(Prazo|Audiencia $referencia, array $dadosPropostos, string $motivo, User $solicitante): SolicitacaoRemarcacao
    {
        $solicitacao = $this->solicitar($referencia, $dadosPropostos, $motivo, $solicitante);
        $descricao = $referencia instanceof Prazo ? "do prazo \"{$referencia->descricao}\"" : 'da audiência de '.$referencia->data_hora?->format('d/m/Y H:i');

        Notification::send(
            User::query()->where('ativo', true)->whereIn('perfil', [Perfil::Administrador, Perfil::AdvogadoPrincipal])->whereKeyNot($solicitante->id)->get(),
            new Aviso('remarcacao_pedida', 'Pedido de remarcação', "{$solicitante->name} pediu a remarcação {$descricao}. Motivo: {$motivo}", [
                'solicitacao_id' => $solicitacao->id,
                $referencia instanceof Prazo ? 'prazo_id' : 'audiencia_id' => $referencia->id,
            ]),
        );

        return $solicitacao;
    }

    /**
     * @throws AuthorizationException
     */
    public function decidir(SolicitacaoRemarcacao $solicitacao, bool $aprovar, User $decisor, ?string $observacao = null): SolicitacaoRemarcacao
    {
        if (Gate::forUser($decisor)->denies('aprovar-remarcacao')) {
            throw new AuthorizationException('Só Administrador ou Advogado Principal aprova remarcação (núcleo D-85a).');
        }

        if ($solicitacao->situacao !== SituacaoSolicitacao::Pendente) {
            throw new LogicException('Esta solicitação já foi decidida.');
        }

        return DB::transaction(function () use ($solicitacao, $aprovar, $decisor, $observacao): SolicitacaoRemarcacao {
            $solicitacao->update([
                'situacao' => $aprovar ? SituacaoSolicitacao::Aprovada : SituacaoSolicitacao::Recusada,
                'decidido_por' => $decisor->id,
                'decidido_em' => now(),
                'observacao_decisao' => $observacao,
            ]);

            if ($aprovar) {
                $this->aplicar($solicitacao, $decisor);
            }

            $this->auditoria->registrar(
                acao: AcaoAuditoria::Aprovar,
                entidade: 'solicitacoes_remarcacao',
                entidadeId: $solicitacao->id,
                dadosDepois: ['decisao' => $solicitacao->situacao->value, 'observacao' => $observacao],
            );

            return $solicitacao;
        });
    }

    private function aplicar(SolicitacaoRemarcacao $solicitacao, User $decisor): void
    {
        $referencia = $solicitacao->referencia;

        if ($referencia instanceof Prazo) {
            $this->prazos->recalcular($referencia, $solicitacao->dados_propostos, 'Remarcação aprovada: '.$solicitacao->motivo, $decisor);

            return;
        }

        if ($referencia instanceof Audiencia) {
            $nova = $referencia->replicate(['codigo_publico', 'situacao', 'resultado']);
            $nova->fill([
                ...$solicitacao->dados_propostos,
                'situacao' => SituacaoAudiencia::Designada,
                'audiencia_anterior_id' => $referencia->id,
                'criado_por' => $decisor->id,
            ]);
            $nova->save();
            $nova->responsaveis()->sync($referencia->responsaveis()->pluck('users.id'));

            $referencia->update(['situacao' => SituacaoAudiencia::Redesignada]);
        }
    }
}

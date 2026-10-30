<?php

namespace App\Services;

use App\Enums\AcaoAuditoria;
use App\Enums\SituacaoPublicacao;
use App\Enums\SituacaoSolicitacao;
use App\Models\Andamento;
use App\Models\Prazo;
use App\Models\Publicacao;
use App\Models\SolicitacaoRemarcacao;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use LogicException;

/**
 * Regras do prazo (D08; especificação 7.4; núcleo D-09, D-85a, D-105a):
 *
 * - Prazo processual nasce de publicação, de andamento do processo ou manual (D42).
 * - Todo prazo nasce com a versão 1 gravada no histórico.
 * - Recalcular gera nova versão, com motivo obrigatório; a anterior fica no histórico.
 * - Prazo vindo de publicação exige que ela esteja vinculada a processo, e
 *   marca a publicação como tratada. Uma publicação gera no máximo um prazo.
 * - Qualquer usuário pede remarcação, com motivo. Só Administrador ou
 *   Advogado Principal aprova; a aprovação gera nova versão e vai para a auditoria.
 */
class Prazos
{
    public function __construct(private Auditoria $auditoria) {}

    /**
     * @param  array<string, mixed>  $dados
     */
    public function criar(array $dados, User $autor, Publicacao|Andamento|null $origem = null): Prazo
    {
        if ($origem instanceof Publicacao && $origem->processo_id === null) {
            throw new LogicException('Vincule a publicação a um processo antes de criar o prazo (núcleo D-105a).');
        }

        $publicacao = $origem instanceof Publicacao ? $origem : null;
        $andamento = $origem instanceof Andamento ? $origem : null;

        return DB::transaction(function () use ($dados, $autor, $origem, $publicacao, $andamento): Prazo {
            $prazo = Prazo::create([
                ...$dados,
                'publicacao_id' => $publicacao?->id,
                'andamento_id' => $andamento?->id,
                'processo_id' => $origem?->processo_id ?? $dados['processo_id'] ?? null,
                'versao' => 1,
            ]);

            $this->gravarVersao($prazo, $autor, 'Cadastro do prazo.');

            if ($publicacao !== null) {
                $publicacao->update([
                    'situacao' => SituacaoPublicacao::Tratada,
                    'tratada_por' => $autor->id,
                    'tratada_em' => now(),
                ]);
            }

            return $prazo;
        });
    }

    /**
     * @param  array<string, mixed>  $novos  data_inicio, dias, tipo_contagem, data_fim e/ou responsavel_id
     */
    public function recalcular(Prazo $prazo, array $novos, string $motivo, User $autor): Prazo
    {
        if (trim($motivo) === '') {
            throw new LogicException('Informe o motivo do recálculo do prazo.');
        }

        return DB::transaction(function () use ($prazo, $novos, $motivo, $autor): Prazo {
            $prazo->fill(array_intersect_key($novos, array_flip(Prazo::CAMPOS_VERSIONADOS)));
            $prazo->versao = $prazo->versao + 1;
            $prazo->save();

            $this->gravarVersao($prazo, $autor, $motivo);

            return $prazo;
        });
    }

    /**
     * @param  array<string, mixed>  $dadosPropostos
     */
    public function solicitarRemarcacao(Prazo $prazo, array $dadosPropostos, string $motivo, User $solicitante): SolicitacaoRemarcacao
    {
        if (trim($motivo) === '') {
            throw new LogicException('Informe o motivo da remarcação.');
        }

        return $prazo->solicitacoes()->create([
            'dados_propostos' => array_intersect_key($dadosPropostos, array_flip(Prazo::CAMPOS_VERSIONADOS)),
            'motivo' => $motivo,
            'solicitante_id' => $solicitante->id,
            'situacao' => SituacaoSolicitacao::Pendente,
        ]);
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

            $referencia = $solicitacao->referencia;

            if ($aprovar && $referencia instanceof Prazo) {
                $this->recalcular($referencia, $solicitacao->dados_propostos, 'Remarcação aprovada: '.$solicitacao->motivo, $decisor);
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

    private function gravarVersao(Prazo $prazo, User $autor, string $motivo): void
    {
        $prazo->historico()->create([
            'versao' => $prazo->versao,
            'data_inicio' => $prazo->data_inicio,
            'dias' => $prazo->dias,
            'tipo_contagem' => $prazo->tipo_contagem,
            'data_fim' => $prazo->data_fim,
            'responsavel_id' => $prazo->responsavel_id,
            'motivo' => $motivo,
            'autor_id' => $autor->id,
            'criado_em' => now(),
        ]);
    }
}

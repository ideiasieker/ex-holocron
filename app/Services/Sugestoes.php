<?php

namespace App\Services;

use App\Enums\OrigemSugestao;
use App\Enums\SituacaoSugestao;
use App\Enums\TipoSugestao;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Models\SugestaoIa;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Sugestões da IA e dos fluxos (D15; núcleo D-106). Nada sugerido vale sem
 * uma pessoa: ela confirma, edita ou descarta. IA nunca cria prazo sozinha:
 * o prazo só nasce no aceite, feito por um usuário ativo.
 */
class Sugestoes
{
    public function __construct(
        private Prazos $prazos,
        private Tarefas $tarefas,
    ) {}

    /**
     * @param  array<string, mixed>|null  $dadosPropostos
     */
    public function registrar(Model $referencia, TipoSugestao $tipo, OrigemSugestao $origem, string $conteudo, ?array $dadosPropostos = null): SugestaoIa
    {
        return SugestaoIa::create([
            'referencia_type' => $referencia->getMorphClass(),
            'referencia_id' => $referencia->getKey(),
            'tipo' => $tipo,
            'origem' => $origem,
            'conteudo' => $conteudo,
            'dados_propostos' => $dadosPropostos,
            'situacao' => SituacaoSugestao::Pendente,
        ]);
    }

    /**
     * Confirma a sugestão, com ou sem ajustes. Prazo e tarefa são criados
     * agora, em nome de quem confirmou.
     *
     * @param  array<string, mixed>  $ajustes
     */
    public function aceitar(SugestaoIa $sugestao, User $revisor, array $ajustes = []): SugestaoIa
    {
        $this->exigirPendente($sugestao);

        if (! $revisor->ativo) {
            throw new LogicException('Só um usuário ativo confirma sugestões (D15).');
        }

        $dados = [...($sugestao->dados_propostos ?? []), ...$ajustes];

        return DB::transaction(function () use ($sugestao, $revisor, $ajustes, $dados): SugestaoIa {
            $resultado = match ($sugestao->tipo) {
                TipoSugestao::Prazo => $this->criarPrazo($sugestao, $dados, $revisor),
                TipoSugestao::Tarefa => $this->tarefas->criar(
                    collect($dados)->except(['responsaveis'])->all(),
                    $dados['responsaveis'] ?? [$revisor->id],
                    $revisor,
                ),
                default => null,
            };

            $sugestao->update([
                'situacao' => $ajustes === [] ? SituacaoSugestao::Aceita : SituacaoSugestao::Editada,
                'revisado_por' => $revisor->id,
                'revisado_em' => now(),
                'resultado_type' => $resultado?->getMorphClass(),
                'resultado_id' => $resultado?->getKey(),
            ]);

            return $sugestao;
        });
    }

    public function rejeitar(SugestaoIa $sugestao, User $revisor, ?string $observacao = null): SugestaoIa
    {
        $this->exigirPendente($sugestao);

        $sugestao->update([
            'situacao' => SituacaoSugestao::Rejeitada,
            'revisado_por' => $revisor->id,
            'revisado_em' => now(),
            'observacao_revisao' => $observacao,
        ]);

        return $sugestao;
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function criarPrazo(SugestaoIa $sugestao, array $dados, User $revisor): Model
    {
        foreach (['responsavel_id' => 'o responsável', 'data_inicio' => 'a data de início', 'data_fim' => 'o vencimento', 'dias' => 'os dias'] as $campo => $nome) {
            if (blank($dados[$campo] ?? null)) {
                throw new LogicException("Para confirmar o prazo, informe {$nome}. O cálculo final é do advogado (núcleo D-10).");
            }
        }

        $referencia = $sugestao->referencia;
        $publicacao = $referencia instanceof Publicacao
            ? $referencia
            : (isset($dados['publicacao_id']) ? Publicacao::query()->find($dados['publicacao_id']) : null);

        return $this->prazos->criar([
            'processo_id' => $referencia instanceof Processo ? $referencia->id : ($dados['processo_id'] ?? null),
            'descricao' => $dados['descricao'] ?? $sugestao->conteudo,
            'tipo' => $dados['tipo'] ?? 'legal',
            'data_inicio' => $dados['data_inicio'],
            'dias' => $dados['dias'],
            'tipo_contagem' => $dados['tipo_contagem'] ?? 'dias_uteis',
            'data_fim' => $dados['data_fim'],
            'responsavel_id' => $dados['responsavel_id'],
        ], $revisor, $publicacao);
    }

    private function exigirPendente(SugestaoIa $sugestao): void
    {
        if ($sugestao->situacao !== SituacaoSugestao::Pendente) {
            throw new LogicException('Esta sugestão já foi revisada.');
        }
    }
}

<?php

namespace App\Services;

use App\Enums\OrigemSugestao;
use App\Enums\SituacaoSugestao;
use App\Enums\TipoSugestao;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Models\SugestaoIa;
use App\Models\User;
use App\Support\DiasUteis;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Sugestões da IA e dos fluxos (D15; núcleo D-106). Nada sugerido vale sem
 * uma pessoa: ela confirma, edita ou descarta. IA nunca cria prazo sozinha:
 * o prazo só nasce no aceite, feito por um usuário ativo.
 *
 * Toda sugestão de prazo já vem com margem de segurança: vence 2 dias úteis
 * antes do prazo legal (D48). Os valores legais ficam guardados ao lado.
 */
class Sugestoes
{
    /**
     * Dias de margem em toda sugestão de prazo (D48).
     */
    public const MARGEM_PRAZO_DIAS = 2;

    public function __construct(
        private Prazos $prazos,
        private Tarefas $tarefas,
    ) {}

    /**
     * @param  array<string, mixed>|null  $dadosPropostos
     */
    public function registrar(Model $referencia, TipoSugestao $tipo, OrigemSugestao $origem, string $conteudo, ?array $dadosPropostos = null): SugestaoIa
    {
        if ($tipo === TipoSugestao::Prazo && $dadosPropostos !== null) {
            $tribunal = $referencia instanceof Processo || $referencia instanceof Publicacao ? $referencia->tribunal : null;
            $dadosPropostos = $this->aplicarMargem($dadosPropostos, $tribunal);
        }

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
     * Sugestão de prazo vence sempre 2 dias úteis antes do vencimento legal
     * (D48), qualquer que seja a contagem do prazo. Dias úteis pulam fins de
     * semana e os feriados cadastrados (nacionais e do tribunal).
     *
     * Os dias acompanham: em dias úteis, 2 a menos; em dias corridos, a
     * distância entre o início e o novo vencimento. Nunca menos que 1 dia.
     *
     * @param  array<string, mixed>  $dados
     * @return array<string, mixed>
     */
    private function aplicarMargem(array $dados, ?string $tribunal): array
    {
        $dados['margem_dias_uteis'] = self::MARGEM_PRAZO_DIAS;
        $corridos = ($dados['tipo_contagem'] ?? 'dias_uteis') === 'dias_corridos';

        if (is_numeric($dados['dias'] ?? null)) {
            $dados['dias_legais'] = (int) $dados['dias'];
            $dados['dias'] = max(1, (int) $dados['dias'] - self::MARGEM_PRAZO_DIAS);
        }

        if (filled($dados['data_fim'] ?? null)) {
            $legal = Carbon::parse($dados['data_fim']);
            $sugerido = DiasUteis::subtrair($legal, self::MARGEM_PRAZO_DIAS, $tribunal);

            $dados['data_fim_legal'] = $legal->toDateString();
            $dados['data_fim'] = $sugerido->toDateString();

            if ($corridos && filled($dados['data_inicio'] ?? null)) {
                $dados['dias'] = max(1, (int) Carbon::parse($dados['data_inicio'])->diffInDays($sugerido));
            }
        }

        return $dados;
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

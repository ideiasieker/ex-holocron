<?php

namespace App\Services;

use App\Enums\SituacaoPublicacao;
use App\Enums\TipoContagem;
use App\Models\Audiencia;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Models\User;
use App\Support\DiasUteis;
use App\Support\NumeroCnj;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Tela de Publicações (núcleo D-102 a D-111; D42).
 *
 * - Tratar exige o vínculo com processo (D-105a).
 * - Tratar aceita prazo, tarefa, audiência e histórico, todos opcionais,
 *   com ao menos uma ação ou a confirmação explícita (D-105).
 * - Uma publicação gera no máximo um prazo (núcleo D-09).
 * - Descartar não pede motivo e não se desfaz (D-108).
 */
class Publicacoes
{
    public function __construct(
        private Prazos $prazos,
        private Tarefas $tarefas,
        private Processos $processos,
    ) {}

    public function vincular(Publicacao $publicacao, Processo $processo): void
    {
        if ($publicacao->situacao !== SituacaoPublicacao::NaoTratada) {
            throw new LogicException('Só publicação não tratada muda de processo.');
        }

        try {
            $publicacao->update(['processo_id' => $processo->id]);
        } catch (UniqueConstraintViolationException) {
            throw new LogicException('Esta mesma publicação já está registrada neste processo.');
        }

        // Com o processo identificado, o aviso de publicação sem processo sai dos não lidos (D42).
        DatabaseNotification::query()
            ->whereNull('read_at')
            ->where('data->tipo', 'publicacao_sem_processo')
            ->where('data->publicacao_id', $publicacao->id)
            ->update(['read_at' => now()]);
    }

    /**
     * Processo cadastrado ou com o número CNJ corrigido: recolhe as
     * publicações que esperavam por ele (decisão do administrador, 30/10/2026).
     */
    public function vincularPendentes(Processo $processo): int
    {
        if ($processo->numero_cnj === null) {
            return 0;
        }

        $vinculadas = 0;

        Publicacao::query()
            ->whereNull('processo_id')
            ->where('situacao', SituacaoPublicacao::NaoTratada)
            ->whereIn('numero_processo_bruto', array_filter([$processo->numero_cnj, NumeroCnj::formatar($processo->numero_cnj)]))
            ->each(function (Publicacao $publicacao) use ($processo, &$vinculadas): void {
                try {
                    $this->vincular($publicacao, $processo);
                    $vinculadas++;
                } catch (LogicException) {
                    // A mesma publicação já está no processo: fica para análise na lista.
                }
            });

        return $vinculadas;
    }

    /**
     * @param  array{
     *     prazo?: array{descricao: string, tipo: string, data_inicio: string, dias: int, tipo_contagem: string, data_fim?: ?string, responsavel_id: int}|null,
     *     tarefa?: array{descricao: string, data: string, responsaveis: list<int>, detalhes?: ?string}|null,
     *     audiencia?: array{tipo: string, data_hora: string, modalidade: string, local?: ?string, link?: ?string, responsaveis: list<int>}|null,
     *     historico?: bool,
     *     sem_acao?: bool,
     * }  $acoes
     */
    public function tratar(Publicacao $publicacao, array $acoes, User $autor): void
    {
        if ($publicacao->processo_id === null) {
            throw new LogicException('Vincule a publicação a um processo antes de tratar (núcleo D-105a).');
        }

        if ($publicacao->situacao !== SituacaoPublicacao::NaoTratada) {
            throw new LogicException('Esta publicação já foi tratada ou descartada.');
        }

        $temAcao = ! empty($acoes['prazo']) || ! empty($acoes['tarefa']) || ! empty($acoes['audiencia']) || ! empty($acoes['historico']);

        if (! $temAcao && empty($acoes['sem_acao'])) {
            throw new LogicException('Escolha ao menos uma ação, ou confirme que a publicação não pede nenhuma.');
        }

        DB::transaction(function () use ($publicacao, $acoes, $autor): void {
            $processo = $publicacao->processo;

            if (! empty($acoes['prazo'])) {
                $this->criarPrazo($publicacao, $processo, $acoes['prazo'], $autor);
            }

            if (! empty($acoes['tarefa'])) {
                $this->tarefas->criarTarefaDaPublicacao(
                    $publicacao,
                    $acoes['tarefa']['descricao'],
                    Carbon::parse($acoes['tarefa']['data']),
                    $acoes['tarefa']['responsaveis'],
                    $autor,
                    $acoes['tarefa']['detalhes'] ?? null,
                );
            }

            if (! empty($acoes['audiencia'])) {
                $audiencia = Audiencia::create([
                    'processo_id' => $processo->id,
                    'tipo' => $acoes['audiencia']['tipo'],
                    'data_hora' => $acoes['audiencia']['data_hora'],
                    'modalidade' => $acoes['audiencia']['modalidade'],
                    'local' => $acoes['audiencia']['local'] ?? null,
                    'link' => $acoes['audiencia']['link'] ?? null,
                    'orgao' => $publicacao->orgao,
                    'criado_por' => $autor->id,
                ]);
                $audiencia->responsaveis()->sync($acoes['audiencia']['responsaveis']);
            }

            // Histórico: o texto da publicação entra como andamento do processo.
            if (! empty($acoes['historico'])) {
                try {
                    $this->processos->registrarAndamento(
                        $processo,
                        Carbon::parse($publicacao->data_disponibilizacao ?? $publicacao->coletado_em),
                        trim(($publicacao->tipo_ato ? $publicacao->tipo_ato.': ' : '').$publicacao->conteudo),
                        $publicacao->fonte,
                    );
                } catch (LogicException) {
                    // Já está no histórico do processo: nada a acrescentar.
                }
            }

            $publicacao->refresh();

            if ($publicacao->situacao === SituacaoPublicacao::NaoTratada) {
                $publicacao->update([
                    'situacao' => SituacaoPublicacao::Tratada,
                    'tratada_por' => $autor->id,
                    'tratada_em' => now(),
                ]);
            }
        });
    }

    public function descartar(Publicacao $publicacao, User $autor): void
    {
        if ($publicacao->situacao !== SituacaoPublicacao::NaoTratada) {
            throw new LogicException('Esta publicação já foi tratada ou descartada.');
        }

        $publicacao->update([
            'situacao' => SituacaoPublicacao::Descartada,
            'tratada_por' => $autor->id,
            'tratada_em' => now(),
        ]);
    }

    /**
     * Data final em dias úteis (com os feriados do tribunal) ou corridos,
     * quando não informada à mão.
     *
     * @param  array<string, mixed>  $dados
     */
    private function criarPrazo(Publicacao $publicacao, Processo $processo, array $dados, User $autor): void
    {
        if ($publicacao->prazo()->exists()) {
            throw new LogicException('Esta publicação já gerou um prazo (núcleo D-09).');
        }

        $inicio = Carbon::parse($dados['data_inicio']);
        $dias = (int) $dados['dias'];

        $fim = filled($dados['data_fim'] ?? null)
            ? Carbon::parse($dados['data_fim'])
            : ($dados['tipo_contagem'] === TipoContagem::DiasUteis->value
                ? DiasUteis::somar($inicio, $dias, $processo->tribunal ?? $publicacao->tribunal)
                : $inicio->copy()->addDays($dias));

        $this->prazos->criar([
            'descricao' => $dados['descricao'],
            'tipo' => $dados['tipo'],
            'data_inicio' => $inicio->toDateString(),
            'dias' => $dias,
            'tipo_contagem' => $dados['tipo_contagem'],
            'data_fim' => $fim->toDateString(),
            'responsavel_id' => $dados['responsavel_id'],
        ], $autor, $publicacao);
    }
}

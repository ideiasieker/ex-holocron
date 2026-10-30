<?php

namespace App\Services;

use App\Enums\GatilhoWorkflow;
use App\Enums\OrigemSugestao;
use App\Enums\OrigemTarefa;
use App\Enums\Perfil;
use App\Enums\PrioridadeTarefa;
use App\Enums\TipoAcaoWorkflow;
use App\Enums\TipoSugestao;
use App\Jobs\ExecutarWorkflow;
use App\Models\Atendimento;
use App\Models\Caso;
use App\Models\ListaTarefa;
use App\Models\Processo;
use App\Models\User;
use App\Models\WorkflowAcao;
use App\Models\WorkflowExecucao;
use App\Models\WorkflowRegra;
use App\Support\Avisos;
use App\Support\NormalizadorBusca;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Motor dos fluxos de tarefas (D10, D15, D47):
 *
 * - disparar(): chamado quando um evento acontece. Cada fluxo ativo daquele
 *   gatilho vira um job na fila, executado pelo worker depois do commit.
 * - executar(): confere a condição, roda as ações em ordem numa transação e
 *   registra a execução (ou o erro) em workflow_execucoes.
 *
 * Ações: criar tarefa, sugerir prazo (nunca cria prazo: vira sugestão para
 * uma pessoa confirmar, D15) e notificar perfis.
 */
class MotorWorkflow
{
    public function __construct(
        private Tarefas $tarefas,
        private Sugestoes $sugestoes,
    ) {}

    /**
     * @param  array<string, mixed>  $contexto
     */
    public function disparar(GatilhoWorkflow $gatilho, array $contexto): void
    {
        $contexto['usuario_id'] ??= Auth::id();

        WorkflowRegra::query()
            ->where('gatilho', $gatilho)
            ->where('ativo', true)
            ->pluck('id')
            ->each(fn (int $regraId) => ExecutarWorkflow::dispatch($regraId, $gatilho->value, $contexto)->afterCommit());
    }

    /**
     * @param  array<string, mixed>  $contexto
     */
    public function executar(WorkflowRegra $regra, GatilhoWorkflow $gatilho, array $contexto): ?WorkflowExecucao
    {
        if (! $regra->ativo || ! $regra->condicaoAtendida($contexto)) {
            return null;
        }

        try {
            $resultado = DB::transaction(fn (): array => $regra->acoes()->get()
                ->map(fn (WorkflowAcao $acao): array => ['acao' => $acao->tipo->value, ...$this->executarAcao($acao, $regra, $contexto)])
                ->all());
        } catch (Throwable $erro) {
            $this->registrar($regra, $gatilho, $contexto, null, $erro->getMessage());

            throw $erro;
        }

        return $this->registrar($regra, $gatilho, $contexto, $resultado, null);
    }

    /**
     * @param  array<string, mixed>  $contexto
     * @return array<string, mixed>
     */
    private function executarAcao(WorkflowAcao $acao, WorkflowRegra $regra, array $contexto): array
    {
        $parametros = $acao->parametros;

        return match ($acao->tipo) {
            TipoAcaoWorkflow::CriarTarefa => $this->criarTarefa($parametros, $regra, $contexto),
            TipoAcaoWorkflow::SugerirPrazo => $this->sugerirPrazo($parametros, $contexto),
            TipoAcaoWorkflow::Notificar => $this->notificar($parametros),
        };
    }

    /**
     * @param  array<string, mixed>  $parametros
     * @param  array<string, mixed>  $contexto
     * @return array<string, mixed>
     */
    private function criarTarefa(array $parametros, WorkflowRegra $regra, array $contexto): array
    {
        $vinculo = $this->vinculo($contexto);
        $responsaveis = $this->responsaveis($parametros, $vinculo);

        if ($responsaveis === []) {
            return ['ignorada' => 'Sem responsável para a tarefa.'];
        }

        $lista = $parametros['lista'] ?? 'Fluxos automáticos';

        $tarefa = $this->tarefas->criar([
            'descricao' => $parametros['descricao'],
            'detalhes' => $parametros['detalhes'] ?? null,
            'data' => today()->addDays((int) ($parametros['dias'] ?? 0)),
            'lista_id' => ListaTarefa::withTrashed()->firstOrCreate(['nome_busca' => NormalizadorBusca::normalizar($lista)], ['nome' => $lista])->id,
            'prioridade' => PrioridadeTarefa::tryFrom($parametros['prioridade'] ?? '') ?? PrioridadeTarefa::Media,
            'origem' => OrigemTarefa::Workflow,
            'processo_id' => $vinculo instanceof Processo ? $vinculo->id : null,
            'caso_id' => $vinculo instanceof Caso ? $vinculo->id : null,
            'atendimento_id' => $vinculo instanceof Atendimento ? $vinculo->id : null,
        ], $responsaveis, $this->autor($regra, $contexto));

        return ['tarefa_id' => $tarefa->id];
    }

    /**
     * @param  array<string, mixed>  $parametros
     * @param  array<string, mixed>  $contexto
     * @return array<string, mixed>
     */
    private function sugerirPrazo(array $parametros, array $contexto): array
    {
        $processo = isset($contexto['processo_id']) ? Processo::query()->find($contexto['processo_id']) : null;

        if ($processo === null) {
            return ['ignorada' => 'Prazo só é sugerido para processo.'];
        }

        $sugestao = $this->sugestoes->registrar(
            referencia: $processo,
            tipo: TipoSugestao::Prazo,
            origem: OrigemSugestao::Workflow,
            conteudo: $parametros['descricao'],
            dadosPropostos: [
                'descricao' => $parametros['descricao'],
                'dias' => $parametros['dias'] ?? null,
                'tipo_contagem' => $parametros['tipo_contagem'] ?? 'dias_uteis',
                'tipo' => $parametros['tipo'] ?? 'legal',
                'publicacao_id' => $contexto['publicacao_id'] ?? null,
            ],
        );

        return ['sugestao_id' => $sugestao->id];
    }

    /**
     * @param  array<string, mixed>  $parametros
     * @return array<string, mixed>
     */
    private function notificar(array $parametros): array
    {
        $perfis = array_map(fn (string $perfil): Perfil => Perfil::from($perfil), $parametros['perfis'] ?? [Perfil::Administrador->value]);
        $destinatarios = User::query()->where('ativo', true)->whereIn('perfil', $perfis)->get();

        foreach ($destinatarios as $usuario) {
            Avisos::paraUsuario($usuario, 'fluxo', $parametros['titulo'] ?? 'Aviso de fluxo automático', $parametros['mensagem']);
        }

        return ['notificados' => $destinatarios->count()];
    }

    /**
     * Processo, caso ou atendimento do evento, nessa ordem de preferência.
     *
     * @param  array<string, mixed>  $contexto
     */
    private function vinculo(array $contexto): Processo|Caso|Atendimento|null
    {
        return match (true) {
            isset($contexto['processo_id']) => Processo::query()->find($contexto['processo_id']),
            isset($contexto['caso_id']) => Caso::query()->find($contexto['caso_id']),
            isset($contexto['atendimento_id']) => Atendimento::query()->find($contexto['atendimento_id']),
            default => null,
        };
    }

    /**
     * "responsaveis": "do_vinculo" usa os responsáveis do processo, caso ou
     * atendimento; uma lista de ids usa esses usuários.
     *
     * @param  array<string, mixed>  $parametros
     * @return list<int>
     */
    private function responsaveis(array $parametros, Processo|Caso|Atendimento|null $vinculo): array
    {
        $definidos = $parametros['responsaveis'] ?? 'do_vinculo';

        if (is_array($definidos)) {
            return array_values(array_map('intval', $definidos));
        }

        return $vinculo?->responsaveis()->pluck('users.id')->map(fn ($id): int => (int) $id)->all() ?? [];
    }

    /**
     * @param  array<string, mixed>  $contexto
     */
    private function autor(WorkflowRegra $regra, array $contexto): User
    {
        return User::query()->find($contexto['usuario_id'] ?? null)
            ?? User::query()->find($regra->criado_por)
            ?? User::query()->where('perfil', Perfil::Administrador)->orderBy('id')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $contexto
     * @param  list<array<string, mixed>>|null  $resultado
     */
    private function registrar(WorkflowRegra $regra, GatilhoWorkflow $gatilho, array $contexto, ?array $resultado, ?string $erro): WorkflowExecucao
    {
        return $regra->execucoes()->create([
            'gatilho' => $gatilho,
            'contexto' => $contexto,
            'resultado' => $resultado,
            'erro' => $erro,
            'executado_em' => now(),
        ]);
    }
}

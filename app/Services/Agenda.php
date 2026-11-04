<?php

namespace App\Services;

use App\Enums\SituacaoAudiencia;
use App\Enums\SituacaoEvento;
use App\Enums\SituacaoPrazo;
use App\Models\Audiencia;
use App\Models\EstadoPrazo;
use App\Models\Evento;
use App\Models\Prazo;
use App\Models\Tarefa;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Agenda: eventos, audiências, prazos e tarefas num formato só (especificação
 * 8.1 e 5; decisão do administrador em 30/10/2026, que mantém o atendimento
 * fora, D-23a). Cada um aparece só para quem pode ver (D-66).
 *
 * Alertas escalonados do prazo: faltam 15, 7, 3 ou 1 dia; "Vence hoje" e
 * "Atrasado" (especificação 8.1).
 */
class Agenda
{
    public const TIPOS = [
        'evento' => 'Eventos',
        'audiencia' => 'Audiências',
        'prazo' => 'Prazos',
        'tarefa' => 'Tarefas',
    ];

    /**
     * Grupos de status, comuns a todos os tipos: o filtro "Status" usa estes.
     */
    /**
     * Períodos rápidos da lista (o "Definir período" usa as datas De e Até).
     */
    public const PERIODOS_RAPIDOS = [
        'hoje' => 'Hoje',
        'amanha' => 'Amanhã',
        'esta_semana' => 'Esta semana',
        'este_mes' => 'Este mês',
        'proximos_3_dias' => 'Próximos 3 dias',
        'proxima_semana' => 'Próxima semana',
        'proximo_mes' => 'Próximo mês',
        'ontem' => 'Ontem',
        'ultimos_7_dias' => 'Últimos 7 dias',
        'ultimos_30_dias' => 'Últimos 30 dias',
        'definir' => 'Definir período',
    ];

    /**
     * Intervalo de datas de um período rápido, com o rótulo para o título da tela.
     *
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    public static function intervaloRapido(string $chave): array
    {
        $hoje = today();

        [$de, $ate] = match ($chave) {
            'hoje' => [$hoje, $hoje],
            'amanha' => [$hoje->copy()->addDay(), $hoje->copy()->addDay()],
            'esta_semana' => [$hoje->copy()->startOfWeek(Carbon::MONDAY), $hoje->copy()->endOfWeek(Carbon::SUNDAY)],
            'este_mes' => [$hoje->copy()->startOfMonth(), $hoje->copy()->endOfMonth()],
            'proximos_3_dias' => [$hoje, $hoje->copy()->addDays(2)],
            'proxima_semana' => [$hoje->copy()->addWeek()->startOfWeek(Carbon::MONDAY), $hoje->copy()->addWeek()->endOfWeek(Carbon::SUNDAY)],
            'proximo_mes' => [$hoje->copy()->addMonthNoOverflow()->startOfMonth(), $hoje->copy()->addMonthNoOverflow()->endOfMonth()],
            'ontem' => [$hoje->copy()->subDay(), $hoje->copy()->subDay()],
            'ultimos_7_dias' => [$hoje->copy()->subDays(6), $hoje],
            'ultimos_30_dias' => [$hoje->copy()->subDays(29), $hoje],
            default => [$hoje, $hoje],
        };

        return [$de->copy()->startOfDay(), $ate->copy()->startOfDay(), self::PERIODOS_RAPIDOS[$chave] ?? 'Período'];
    }

    public const STATUS = [
        'aberto' => 'Em aberto',
        'concluido' => 'Concluído',
        'cancelado' => 'Cancelado',
    ];

    private const ALERTAS_DE_PRAZO = [15, 7, 3, 1];

    /**
     * Grupo de status de uma situação de evento, audiência, prazo ou tarefa.
     */
    public static function grupoStatus(string $situacao): string
    {
        return match ($situacao) {
            'realizado', 'realizada', 'feita', 'concluida', 'cumprido' => 'concluido',
            'cancelado', 'cancelada', 'perdido', 'redesignada' => 'cancelado',
            default => 'aberto',
        };
    }

    private ?int $etiqueta = null;

    private ?int $criadoPor = null;

    /**
     * Só eventos e audiências criados por este usuário. Prazos e tarefas saem da lista enquanto o filtro estiver ativo.
     */
    public function criadoPor(?int $usuario): self
    {
        $this->criadoPor = $usuario;

        return $this;
    }

    /**
     * Só o que tem a etiqueta. Prazos e audiências usam a do processo.
     */
    public function comEtiqueta(?int $etiqueta): self
    {
        $this->etiqueta = $etiqueta;

        return $this;
    }

    /**
     * @param  list<string>  $tipos
     * @param  list<int>|null  $pessoas  só os destas pessoas (null: todos)
     * @return Collection<int, array{tipo: string, titulo: string, inicio: Carbon, dia_inteiro: bool, url: string, detalhe: string, alerta: ?string, situacao: string}>
     */
    public function itens(User $usuario, CarbonInterface $de, CarbonInterface $ate, array $tipos, ?array $pessoas = null, string $termo = '', array $status = []): Collection
    {
        $de = Carbon::parse($de)->startOfDay();
        $ate = Carbon::parse($ate)->endOfDay();
        $termo = trim($termo);
        $itens = collect();

        if ($this->criadoPor !== null) {
            $tipos = array_values(array_intersect($tipos, ['evento', 'audiencia']));
        }

        if (in_array('evento', $tipos, true)) {
            $itens = $itens->concat($this->eventos($usuario, $de, $ate, $pessoas, $termo));
        }

        if (in_array('audiencia', $tipos, true)) {
            $itens = $itens->concat($this->audiencias($usuario, $de, $ate, $pessoas, $termo));
        }

        if (in_array('prazo', $tipos, true)) {
            $itens = $itens->concat($this->prazos($usuario, $de, $ate, $pessoas, $termo));
        }

        if (in_array('tarefa', $tipos, true)) {
            $itens = $itens->concat($this->tarefas($usuario, $de, $ate, $pessoas, $termo));
        }

        if ($status !== []) {
            $itens = $itens->filter(fn (array $item): bool => in_array($item['status'], $status, true));
        }

        // Dia inteiro (prazo, tarefa) antes dos horários do mesmo dia.
        return $itens->sortBy(fn (array $item): string => $item['inicio']->format('Y-m-d').($item['dia_inteiro'] ? '0' : '1').$item['inicio']->format('H:i'))->values();
    }

    /**
     * Prazos e tarefas atrasados, para o topo da lista (especificação 8.1).
     *
     * @param  list<string>  $tipos
     * @param  list<int>|null  $pessoas
     * @return Collection<int, array<string, mixed>>
     */
    public function atrasados(User $usuario, array $tipos, ?array $pessoas = null): Collection
    {
        $ontem = today()->subDay()->endOfDay();
        $inicio = Carbon::parse('2000-01-01');
        $itens = collect();

        if (in_array('prazo', $tipos, true)) {
            $itens = $itens->concat($this->prazos($usuario, $inicio, $ontem, $pessoas, ''));
        }

        if (in_array('tarefa', $tipos, true)) {
            // D-54: o painel de atrasos conta só tarefas em aberto (pendente ou em andamento) com data passada.
            $itens = $itens->concat($this->tarefas($usuario, $inicio, $ontem, $pessoas, '')->filter(fn (array $item): bool => $item['alerta'] === 'Atrasada'));
        }

        return $itens->sortBy(fn (array $item): string => $item['inicio']->format('Y-m-d'))->values();
    }

    /**
     * @param  list<int>|null  $pessoas
     * @return Collection<int, array<string, mixed>>
     */
    private function eventos(User $usuario, Carbon $de, Carbon $ate, ?array $pessoas, string $termo): Collection
    {
        return Evento::query()
            ->visiveisPara($usuario)
            ->with(['processo', 'atendimento.contatos', 'responsaveis'])
            ->whereBetween('inicio', [$de, $ate])
            ->when($pessoas !== null, fn (Builder $consulta) => $consulta->whereHas('responsaveis', fn (Builder $r) => $r->whereIn('users.id', $pessoas)))
            ->when(mb_strlen($termo) >= 2, fn (Builder $consulta) => $consulta->pesquisar($termo))
            ->when($this->etiqueta, fn (Builder $consulta, int $etiqueta) => $consulta->comEtiqueta($etiqueta))
            ->when($this->criadoPor, fn (Builder $consulta, int $autor) => $consulta->where('criado_por', $autor))
            ->get()
            ->map(fn (Evento $evento): array => [
                'tipo' => 'evento',
                'titulo' => $evento->titulo,
                'inicio' => $evento->inicio,
                'dia_inteiro' => $evento->dia_inteiro,
                'url' => route('eventos.show', $evento),
                'detalhe' => collect([$evento->local, $evento->responsaveis->pluck('name')->implode(', ')])->filter()->implode(' · '),
                'alerta' => null,
                'situacao' => $evento->situacao->rotulo(), 'status' => self::grupoStatus($evento->situacao->value),
                'cancelado' => $evento->situacao === SituacaoEvento::Cancelado,
            ]);
    }

    /**
     * @param  list<int>|null  $pessoas
     * @return Collection<int, array<string, mixed>>
     */
    private function audiencias(User $usuario, Carbon $de, Carbon $ate, ?array $pessoas, string $termo): Collection
    {
        return Audiencia::query()
            ->visiveisPara($usuario)
            ->with(['processo', 'responsaveis'])
            ->whereBetween('data_hora', [$de, $ate])
            // A redesignada deu lugar a outra; só a nova aparece.
            ->where('situacao', '!=', SituacaoAudiencia::Redesignada)
            ->when($pessoas !== null, fn (Builder $consulta) => $consulta->whereHas('responsaveis', fn (Builder $r) => $r->whereIn('users.id', $pessoas)))
            ->when(mb_strlen($termo) >= 2, fn (Builder $consulta) => $consulta->where(fn (Builder $busca) => $busca
                ->where('local', 'like', "%{$termo}%")
                ->orWhereHas('processo.contatos', fn (Builder $contatos) => $contatos->pesquisar($termo))))
            ->when($this->etiqueta, fn (Builder $consulta, int $etiqueta) => $consulta->whereHas('processo', fn (Builder $processo) => $processo->comEtiqueta($etiqueta)))
            ->when($this->criadoPor, fn (Builder $consulta, int $autor) => $consulta->where('criado_por', $autor))
            ->get()
            ->map(fn (Audiencia $audiencia): array => [
                'tipo' => 'audiencia',
                'titulo' => 'Audiência de '.mb_strtolower($audiencia->tipo->rotulo()),
                'inicio' => $audiencia->data_hora,
                'dia_inteiro' => false,
                'url' => route('audiencias.show', $audiencia),
                'detalhe' => collect([
                    $audiencia->processo?->numeroCnjFormatado() ?? $audiencia->processo?->objeto,
                    $audiencia->local,
                ])->filter()->implode(' · '),
                'alerta' => null,
                'situacao' => $audiencia->situacao->rotulo(), 'status' => self::grupoStatus($audiencia->situacao->value),
                'cancelado' => $audiencia->situacao === SituacaoAudiencia::Cancelada,
            ]);
    }

    /**
     * Só os prazos abertos.
     *
     * @param  list<int>|null  $pessoas
     * @return Collection<int, array<string, mixed>>
     */
    private function prazos(User $usuario, Carbon $de, Carbon $ate, ?array $pessoas, string $termo): Collection
    {
        return Prazo::query()
            ->visiveisPara($usuario)
            ->with(['processo', 'responsavel'])
            ->where('estado_id', EstadoPrazo::doSistema(SituacaoPrazo::Aberto)->id)
            ->whereBetween('data_fim', [$de->toDateString(), $ate->toDateString()])
            ->when($pessoas !== null, fn (Builder $consulta) => $consulta->whereIn('responsavel_id', $pessoas))
            ->when(mb_strlen($termo) >= 2, fn (Builder $consulta) => $consulta->where('descricao', 'like', "%{$termo}%"))
            ->when($this->etiqueta, fn (Builder $consulta, int $etiqueta) => $consulta->whereHas('processo', fn (Builder $processo) => $processo->comEtiqueta($etiqueta)))
            ->get()
            ->map(fn (Prazo $prazo): array => [
                'tipo' => 'prazo',
                'titulo' => 'Prazo: '.$prazo->descricao,
                'inicio' => $prazo->data_fim->copy()->startOfDay(),
                'dia_inteiro' => true,
                'url' => route('prazos.show', $prazo),
                'detalhe' => collect([$prazo->processo?->numeroCnjFormatado() ?? 'Extrajudicial', $prazo->responsavel?->name])->filter()->implode(' · '),
                'alerta' => self::alerta($prazo->data_fim),
                'situacao' => 'Aberto', 'status' => 'aberto',
                'cancelado' => false,
            ]);
    }

    /**
     * Só as tarefas a concluir.
     *
     * @param  list<int>|null  $pessoas
     * @return Collection<int, array<string, mixed>>
     */
    private function tarefas(User $usuario, Carbon $de, Carbon $ate, ?array $pessoas, string $termo): Collection
    {
        return Tarefa::query()
            ->visiveisPara($usuario)
            ->with(['responsaveis', 'processo'])
            ->whereIn('situacao', Tarefa::aConcluir())
            // whereDate: a coluna é date, mas o SQLite dos testes guarda com hora e o between falharia no dia exato.
            ->whereDate('data', '>=', $de->toDateString())
            ->whereDate('data', '<=', $ate->toDateString())
            ->when($pessoas !== null, fn (Builder $consulta) => $consulta->whereHas('responsaveis', fn (Builder $r) => $r->whereIn('users.id', $pessoas)))
            ->when(mb_strlen($termo) >= 2, fn (Builder $consulta) => $consulta->pesquisar($termo))
            ->when($this->etiqueta, fn (Builder $consulta, int $etiqueta) => $consulta->comEtiqueta($etiqueta))
            ->get()
            ->map(fn (Tarefa $tarefa): array => [
                'tipo' => 'tarefa',
                'titulo' => 'Tarefa: '.$tarefa->descricao,
                'inicio' => $tarefa->data->copy()->startOfDay(),
                'dia_inteiro' => true,
                'url' => route('tarefas.show', $tarefa),
                'detalhe' => $tarefa->responsaveis->pluck('name')->implode(', '),
                'alerta' => $tarefa->estaAtrasada() ? 'Atrasada' : ($tarefa->data->isToday() ? 'Vence hoje' : null),
                'situacao' => $tarefa->situacao->rotulo(), 'status' => self::grupoStatus($tarefa->situacao->value),
                'cancelado' => false,
            ]);
    }

    /**
     * Alerta escalonado do prazo (especificação 8.1).
     */
    public static function alerta(CarbonInterface $fim): ?string
    {
        $dias = (int) today()->diffInDays(Carbon::parse($fim)->startOfDay(), false);

        return match (true) {
            $dias < 0 => 'Atrasado',
            $dias === 0 => 'Vence hoje',
            in_array($dias, self::ALERTAS_DE_PRAZO, true) => $dias === 1 ? 'Falta 1 dia' : "Faltam {$dias} dias",
            default => null,
        };
    }
}

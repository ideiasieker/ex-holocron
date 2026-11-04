<?php

namespace App\Http\Controllers;

use App\Enums\MostrarEtiquetaEm;
use App\Enums\SituacaoTarefa;
use App\Models\Etiqueta;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\Agenda;
use App\Support\Periodo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Área de Trabalho: tarefas (com filtros por responsável e situação), agenda da semana e notificações.
 * Por padrão, as tarefas do próprio usuário a concluir.
 */
class InicioController extends Controller
{
    /**
     * Situações do filtro. "Atrasada" é pendente com data passada (não é gravada).
     */
    public const SITUACOES_FILTRO = [
        'pendente' => 'Pendente',
        'atrasada' => 'Atrasada',
        'feita' => 'Feita',
        'concluida' => 'Concluída',
    ];

    /**
     * Opções do filtro de data. "Todas as datas" é o padrão (sem filtro de data).
     */
    public const PERIODOS_FILTRO = [
        'todas' => 'Todas as datas',
        'hoje' => 'Hoje',
        'semana' => 'Esta semana',
        'mes' => 'Este mês',
        'ano' => 'Este ano',
        'periodo' => 'Definir período',
    ];

    /**
     * Tipos de registro do gráfico de indicadores e da lista da agenda, com o rótulo de cada um.
     */
    public const TIPOS_INDICADORES = [
        'tarefa' => 'Tarefas',
        'evento' => 'Eventos',
        'prazo' => 'Prazos',
        'audiencia' => 'Audiências',
    ];

    /**
     * Situações mostradas em cada indicador (o mesmo valor vale para tarefa, evento, prazo e audiência).
     * Cancelados não entram na contagem.
     */
    public const STATUS_INDICADORES = [
        'concluido' => ['rotulo' => 'Concluídas', 'cor' => '#2D8F6F'],
        'atrasado' => ['rotulo' => 'Atrasadas', 'cor' => '#B5523B'],
        'a_concluir' => ['rotulo' => 'A concluir', 'cor' => '#A8A254'],
    ];

    /**
     * Períodos do gráfico de indicadores e da lista da agenda.
     */
    public const MODOS_INDICADORES = ['dia' => 'Dia', 'semana' => 'Semana', 'mes' => 'Mês'];

    /**
     * Períodos da lista da agenda. O padrão é o mês.
     */
    public const MODOS_AGENDA = ['dia' => 'Dia', 'semana' => 'Semana', 'mes' => 'Mês'];

    /**
     * Cor de fundo da linha de cada tipo na agenda da Início (e do indicador da legenda).
     */
    public const CORES_TIPOS_AGENDA = [
        'evento' => '#86CDBF',
        'audiencia' => '#EE9C84',
        'prazo' => '#9DB4E8',
        'tarefa' => '#E9CF62',
    ];

    public function __invoke(Request $request, Agenda $agenda): View
    {
        $usuario = $request->user();
        $filtros = $this->filtrosDasTarefas($request, $usuario);

        $consultaTarefas = $this->tarefasDoFiltro($usuario, $filtros);
        $indicadores = $this->indicadores($request, $usuario, $agenda);

        return view('inicio', [
            'tarefas' => (clone $consultaTarefas)->orderBy('data')->limit(10)->get(),
            'totalTarefas' => (clone $consultaTarefas)->count(),
            'tarefasAtrasadas' => Tarefa::query()
                ->whereHas('responsaveis', fn (Builder $responsaveis) => $responsaveis->whereKey($usuario->id))
                ->where('situacao', SituacaoTarefa::Pendente)
                ->whereDate('data', '<', today())
                ->count(),
            'filtrosTarefas' => $filtros,
            'situacoesFiltro' => $this->opcoesEmOrdemAlfabetica(self::SITUACOES_FILTRO),
            'periodosFiltro' => self::PERIODOS_FILTRO,
            'responsaveisFiltro' => $this->opcoesEmOrdemAlfabetica(User::query()->where('ativo', true)->pluck('name', 'id')->all()),
            'etiquetasTarefa' => Etiqueta::ativas(MostrarEtiquetaEm::Tarefa),
            'indicadores' => $indicadores,
            'agenda' => $this->agenda($request, $usuario, $agenda),
        ]);
    }

    /**
     * Gráfico de indicadores, pelo período e pelo escopo escolhidos no próprio bloco.
     * Padrão: a semana atual e os dados do próprio usuário. "escritorio" mostra o total do escritório.
     *
     * @return array{modo: string, data: Carbon, periodo: array{de: Carbon, ate: Carbon, anterior: Carbon, proxima: Carbon, titulo: string}, escolhido: 'meu'|'escritorio', linhas: list<array{tipo: string, rotulo: string, contagens: array<string, int>, total: int}>, maximo: int}
     */
    private function indicadores(Request $request, User $usuario, Agenda $agenda): array
    {
        $modo = array_key_exists((string) $request->input('indicadores_modo'), self::MODOS_INDICADORES)
            ? (string) $request->input('indicadores_modo')
            : 'semana';
        $data = $this->dataDoFiltro($request->input('indicadores_data')) ?? today();
        $periodo = Periodo::calcular($modo, $data);

        // Cada um vê os próprios dados ou o total do escritório (o que o perfil permite ver).
        $escolhido = $request->input('indicadores_usuario') === 'escritorio' ? 'escritorio' : 'meu';
        $pessoas = $escolhido === 'meu' ? [$usuario->id] : null;

        $itens = $agenda->itens($usuario, $periodo['de'], $periodo['ate'], array_keys(self::TIPOS_INDICADORES), $pessoas);

        $hoje = today()->startOfDay();
        $situacaoDoItem = fn (array $item): ?string => match (true) {
            $item['status'] === 'cancelado' => null,
            $item['status'] === 'concluido' => 'concluido',
            $item['inicio']->lt($hoje) => 'atrasado',
            default => 'a_concluir',
        };

        $linhas = collect(self::TIPOS_INDICADORES)->map(function (string $rotulo, string $tipo) use ($itens, $situacaoDoItem): array {
            $contagens = collect(self::STATUS_INDICADORES)->map(fn (array $status, string $chave): int => $itens
                ->where('tipo', $tipo)
                ->filter(fn (array $item): bool => $situacaoDoItem($item) === $chave)
                ->count())->all();

            return ['tipo' => $tipo, 'rotulo' => $rotulo, 'contagens' => $contagens, 'total' => array_sum($contagens)];
        })->values()->all();

        $maximo = max(1, ...array_map(fn (array $linha): int => $linha['total'], $linhas));

        return [
            'modo' => $modo,
            'data' => $data,
            'periodo' => $periodo,
            'escolhido' => $escolhido,
            'linhas' => $linhas,
            'maximo' => $maximo,
        ];
    }

    /**
     * Lista da agenda do usuário logado, com período próprio (dia, semana ou mês; padrão: mês).
     * Independe do gráfico: não usa nem altera os parâmetros de indicadores.
     *
     * @return array{modo: string, data: Carbon, periodo: array{de: Carbon, ate: Carbon, anterior: Carbon, proxima: Carbon, titulo: string}, itens: Collection<int, array<string, mixed>>}
     */
    private function agenda(Request $request, User $usuario, Agenda $agenda): array
    {
        $modo = array_key_exists((string) $request->input('agenda_modo'), self::MODOS_AGENDA)
            ? (string) $request->input('agenda_modo')
            : 'mes';
        $data = $this->dataDoFiltro($request->input('agenda_data')) ?? today();
        $periodo = Periodo::calcular($modo, $data);

        // Intervalo exato do modo: a grade do mês da Periodo inclui dias de meses vizinhos.
        [$de, $ate] = match ($modo) {
            'dia' => [$data->copy()->startOfDay(), $data->copy()->endOfDay()],
            'semana' => [$data->copy()->startOfWeek(Carbon::MONDAY), $data->copy()->endOfWeek(Carbon::SUNDAY)],
            default => [$data->copy()->startOfMonth(), $data->copy()->endOfMonth()],
        };

        $itens = $agenda->itens($usuario, $de, $ate, array_keys(self::TIPOS_INDICADORES), [$usuario->id]);

        return ['modo' => $modo, 'data' => $data, 'periodo' => $periodo, 'itens' => $itens->values()];
    }

    /**
     * Opções do filtro em ordem alfabética pelo texto (sem diferenciar acento nem maiúscula).
     *
     * @param  array<int|string, string>  $opcoes
     * @return array<int|string, string>
     */
    private function opcoesEmOrdemAlfabetica(array $opcoes): array
    {
        uasort($opcoes, fn (string $a, string $b): int => strcmp(Str::lower(Str::ascii($a)), Str::lower(Str::ascii($b))));

        return $opcoes;
    }

    /**
     * Sem filtro enviado, o padrão é o próprio usuário, as situações a concluir e todas as datas. Com o filtro
     * enviado, cada campo de múltipla escolha mostra só o que está marcado; nada marcado não mostra tarefa alguma.
     *
     * @return array{responsaveis: list<int>, situacoes: list<string>, periodo: array{modo: string, de: ?string, ate: ?string}}
     */
    private function filtrosDasTarefas(Request $request, User $usuario): array
    {
        if (! $request->boolean('filtrado')) {
            return ['responsaveis' => [$usuario->id], 'situacoes' => ['pendente', 'feita'], 'periodo' => ['modo' => 'todas', 'de' => null, 'ate' => null]];
        }

        return [
            'responsaveis' => array_values(array_unique(array_map('intval', (array) $request->input('responsavel', [])))),
            'situacoes' => array_values(array_intersect((array) $request->input('situacao', []), array_keys(self::SITUACOES_FILTRO))),
            'periodo' => $this->periodoDoFiltro($request),
        ];
    }

    /**
     * Período escolhido no filtro de data. "Definir período" só vale com De e Até válidos, com Até não antes de De.
     *
     * @return array{modo: string, de: ?string, ate: ?string}
     */
    private function periodoDoFiltro(Request $request): array
    {
        $modo = (string) $request->input('periodo_modo', 'todas');

        if (! array_key_exists($modo, self::PERIODOS_FILTRO)) {
            return ['modo' => 'todas', 'de' => null, 'ate' => null];
        }

        if ($modo === 'periodo') {
            $de = $this->dataDoFiltro($request->input('de'));
            $ate = $this->dataDoFiltro($request->input('ate'));

            if ($de !== null && $ate !== null && $ate->gte($de)) {
                return ['modo' => 'periodo', 'de' => $de->toDateString(), 'ate' => $ate->toDateString()];
            }

            return ['modo' => 'todas', 'de' => null, 'ate' => null];
        }

        return ['modo' => $modo, 'de' => null, 'ate' => null];
    }

    private function dataDoFiltro(mixed $valor): ?Carbon
    {
        if (! is_string($valor) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d', $valor)->startOfDay();
    }

    /**
     * Intervalo de datas (inclusive) do filtro, ou null quando não há filtro de data.
     *
     * @param  array{modo: string, de: ?string, ate: ?string}  $periodo
     * @return array{0: string, 1: string}|null
     */
    private function intervaloDoPeriodo(array $periodo): ?array
    {
        return match ($periodo['modo']) {
            'todas' => null,
            'periodo' => [$periodo['de'], $periodo['ate']],
            'hoje' => [today()->toDateString(), today()->toDateString()],
            default => (function () use ($periodo): array {
                $calculado = Periodo::calcular(['semana' => 'semana', 'mes' => 'mes', 'ano' => 'ano'][$periodo['modo']], today());

                return [$calculado['de']->toDateString(), $calculado['ate']->toDateString()];
            })(),
        };
    }

    /**
     * @param  array{responsaveis: list<int>, situacoes: list<string>, periodo: array{modo: string, de: ?string, ate: ?string}}  $filtros
     */
    private function tarefasDoFiltro(User $usuario, array $filtros): Builder
    {
        $intervalo = $this->intervaloDoPeriodo($filtros['periodo']);

        return Tarefa::query()
            ->visiveisPara($usuario)
            ->with(['responsaveis', 'etiquetas', 'processo.contatos'])
            ->when($intervalo !== null, fn (Builder $consulta) => $consulta
                ->whereDate('data', '>=', $intervalo[0])
                ->whereDate('data', '<=', $intervalo[1]))
            ->when($filtros['responsaveis'] === [] || $filtros['situacoes'] === [], fn (Builder $consulta) => $consulta->whereRaw('1 = 0'))
            ->when($filtros['responsaveis'] !== [], fn (Builder $consulta) => $consulta
                ->whereHas('responsaveis', fn (Builder $responsaveis) => $responsaveis->whereIn('users.id', $filtros['responsaveis'])))
            ->when($filtros['situacoes'] !== [], fn (Builder $consulta) => $consulta
                ->where(function (Builder $situacao) use ($filtros): void {
                    $escolhidas = $filtros['situacoes'];

                    // Com "Pendente", todas as pendentes entram; "Atrasada" sozinha pega só as vencidas.
                    if (in_array('pendente', $escolhidas, true)) {
                        $situacao->orWhere('situacao', SituacaoTarefa::Pendente);
                    } elseif (in_array('atrasada', $escolhidas, true)) {
                        $situacao->orWhere(fn (Builder $vencidas) => $vencidas
                            ->where('situacao', SituacaoTarefa::Pendente)
                            ->whereDate('data', '<', today()));
                    }

                    if (in_array('feita', $escolhidas, true)) {
                        $situacao->orWhere('situacao', SituacaoTarefa::Feita);
                    }

                    if (in_array('concluida', $escolhidas, true)) {
                        $situacao->orWhere('situacao', SituacaoTarefa::Concluida);
                    }
                }));
    }
}

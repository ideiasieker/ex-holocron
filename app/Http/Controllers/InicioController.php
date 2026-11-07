<?php

namespace App\Http\Controllers;

use App\Enums\MostrarEtiquetaEm;
use App\Enums\Perfil;
use App\Enums\SituacaoPublicacao;
use App\Enums\SituacaoTarefa;
use App\Enums\TipoOabMonitorada;
use App\Models\Andamento;
use App\Models\Equipe;
use App\Models\Etiqueta;
use App\Models\OabMonitorada;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\Agenda;
use App\Support\Periodo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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
     * Períodos da lista da agenda. O padrão é "proximos": de hoje até mais 7 dias.
     */
    public const MODOS_AGENDA = ['proximos' => 'Próximos 7 dias', 'dia' => 'Dia', 'semana' => 'Semana', 'mes' => 'Mês'];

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
            'movimentacoes' => $this->movimentacoesProcessuais($usuario),
        ]);
    }

    /**
     * Gráfico de indicadores, pelo período e pelo escopo escolhidos no próprio bloco.
     * Padrão: a semana atual e os dados do próprio usuário. "escritorio" mostra o total do escritório.
     *
     * @return array{modo: string, data: Carbon, periodo: array{de: Carbon, ate: Carbon, anterior: Carbon, proxima: Carbon, titulo: string}, escolhido: string, opcoes: array<string, string>, linhas: list<array{tipo: string, rotulo: string, contagens: array<string, int>, total: int}>, maximo: int}
     */
    private function indicadores(Request $request, User $usuario, Agenda $agenda): array
    {
        $modo = array_key_exists((string) $request->input('indicadores_modo'), self::MODOS_INDICADORES)
            ? (string) $request->input('indicadores_modo')
            : 'semana';
        $data = $this->dataDoFiltro($request->input('indicadores_data')) ?? today();
        $periodo = Periodo::calcular($modo, $data);

        // Só administrador e advogado principal escolhem outras pessoas, equipes ou o escritório. Os demais veem os próprios dados.
        $podeVerOutros = in_array($usuario->perfil, [Perfil::Administrador, Perfil::AdvogadoPrincipal], true);
        $escolhido = $podeVerOutros ? (string) $request->input('indicadores_usuario', 'meu') : 'meu';
        $pessoas = $this->pessoasDoEscopo($escolhido, $usuario);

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
            'opcoes' => $podeVerOutros ? $this->opcoesDoEscopo($usuario) : [],
            'linhas' => $linhas,
            'maximo' => $maximo,
        ];
    }

    /**
     * Pessoas do escopo escolhido: "meu", "escritorio" (null, sem restrição de pessoa), "equipe-{id}" ou "usuario-{id}".
     *
     * @return list<int>|null
     */
    private function pessoasDoEscopo(string $escolhido, User $usuario): ?array
    {
        if ($escolhido === 'escritorio') {
            return null;
        }

        if (str_starts_with($escolhido, 'equipe-')) {
            return DB::table('equipe_usuario')
                ->where('equipe_id', (int) substr($escolhido, 7))
                ->pluck('usuario_id')
                ->map(fn ($id): int => (int) $id)
                ->all();
        }

        if (str_starts_with($escolhido, 'usuario-')) {
            $id = (int) substr($escolhido, 8);

            return User::query()->where('ativo', true)->whereKey($id)->exists() ? [$id] : [$usuario->id];
        }

        return [$usuario->id];
    }

    /**
     * Opções do seletor de escopo (só para administrador e advogado principal).
     *
     * @return array<string, string>
     */
    private function opcoesDoEscopo(User $usuario): array
    {
        $opcoes = ['meu' => 'Meus dados', 'escritorio' => 'Escritório (todos os usuários)'];

        foreach (Equipe::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']) as $equipe) {
            $opcoes['equipe-'.$equipe->id] = 'Equipe: '.$equipe->nome;
        }

        foreach (User::query()->where('ativo', true)->whereKeyNot($usuario->id)->orderBy('name')->get(['id', 'name']) as $pessoa) {
            $opcoes['usuario-'.$pessoa->id] = $pessoa->name;
        }

        return $opcoes;
    }

    /**
     * Processos com o andamento mais recente (publicação ou movimentação) dos últimos 5 dias, do mais recente ao mais antigo.
     * Publicações: as das OABs do escritório (advogado principal e sociedades), as recebidas pelo usuário
     * e as de processos que ele vê. Movimentações: as de processos que ele vê.
     *
     * @return Collection<int, array{data: Carbon, processo: Processo, pode_ver: bool, publicacao: ?Publicacao}>
     */
    /**
     * O texto da publicação do DJEN começa em "Conteúdo"; sem esse rótulo, mostra tudo.
     */
    private static function textoDaPublicacao(string $conteudo): string
    {
        $posicao = mb_stripos($conteudo, 'Conteúdo');

        return trim($posicao === false ? $conteudo : mb_substr($conteudo, $posicao + mb_strlen('Conteúdo')), " \t\n\r\0\x0B:");
    }

    private function movimentacoesProcessuais(User $usuario): Collection
    {
        $oabsDoEscritorio = OabMonitorada::query()
            ->where('ativo', true)
            ->where(fn (Builder $oabs) => $oabs
                ->where('tipo', TipoOabMonitorada::Sociedade)
                ->orWhereHas('usuario', fn (Builder $advogados) => $advogados->where('perfil', Perfil::AdvogadoPrincipal)))
            ->pluck('id')
            ->all();

        // Administrador e advogado principal veem tudo o que o cadastro de processos permite; os demais, só os processos em que são responsáveis.
        $veTudo = in_array($usuario->perfil, [Perfil::Administrador, Perfil::AdvogadoPrincipal], true);
        $processosDoUsuario = fn (Builder $processos) => $veTudo
            ? $processos->visiveisPara($usuario)
            : $processos->whereHas('responsaveis', fn (Builder $responsaveis) => $responsaveis->whereKey($usuario->id));

        // Só os últimos 5 dias (hoje e os 4 anteriores).
        $inicio = today()->subDays(4)->startOfDay();

        $publicacoes = Publicacao::query()
            ->whereNotNull('processo_id')
            ->where(fn (Builder $recentes) => $recentes
                ->whereDate('data_publicacao', '>=', $inicio)
                ->orWhere(fn (Builder $semPublicacao) => $semPublicacao
                    ->whereNull('data_publicacao')
                    ->whereDate('data_disponibilizacao', '>=', $inicio)))
            ->where(fn (Builder $visiveis) => $visiveis
                ->whereHas('oabs', fn (Builder $oabs) => $oabs->whereKey($oabsDoEscritorio))
                ->orWhereHas('oabs.destinatarios', fn (Builder $destinatarios) => $destinatarios->whereKey($usuario->id))
                ->orWhereHas('processo', $processosDoUsuario))
            ->with('processo')
            ->orderByDesc('data_publicacao')
            ->limit(500)
            ->get()
            ->map(fn (Publicacao $publicacao): array => [
                'data' => ($dataDaPublicacao = $publicacao->data_publicacao ?? $publicacao->data_disponibilizacao) ? Carbon::parse($dataDaPublicacao) : null,
                'processo' => $publicacao->processo,
                'texto' => self::textoDaPublicacao((string) $publicacao->conteudo),
                'publicacao' => $publicacao,
            ]);

        $andamentos = Andamento::query()
            ->with('processo')
            ->whereDate('data', '>=', $inicio)
            ->whereHas('processo', $processosDoUsuario)
            ->orderByDesc('data')
            ->limit(500)
            ->get()
            ->map(fn (Andamento $andamento): array => ['data' => $andamento->data, 'processo' => $andamento->processo, 'publicacao' => null, 'texto' => (string) $andamento->descricao]);

        return $publicacoes->concat($andamentos)
            ->filter(fn (array $item): bool => $item['processo'] !== null && $item['data'] !== null)
            ->groupBy(fn (array $item): int => $item['processo']->id)
            // A linha segue o item mais recente, mas o olho aponta para a publicação mais recente do processo,
            // mesmo quando uma movimentação do DataJud é mais nova.
            ->map(function (Collection $grupo): array {
                $publicacao = $grupo
                    ->filter(fn (array $item): bool => $item['publicacao'] !== null)
                    ->sortByDesc(fn (array $item): int => $item['data']->getTimestamp())
                    ->first()['publicacao'] ?? null;

                return [...$grupo->sortByDesc(fn (array $item): int => $item['data']->getTimestamp())->first(), 'publicacao' => $publicacao];
            })
            ->filter(fn (array $item): bool => $item['publicacao'] === null || $item['publicacao']->situacao === SituacaoPublicacao::NaoTratada)
            ->sortByDesc(fn (array $item): int => $item['data']->getTimestamp())
            ->map(fn (array $item): array => [...$item, 'pode_ver' => $item['processo']->visivelPara($usuario)])
            ->values();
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
            : 'proximos';
        $data = $this->dataDoFiltro($request->input('agenda_data')) ?? today();

        if ($modo === 'proximos') {
            // Padrão: de hoje até mais 7 dias. Setas avançam ou voltam 8 dias.
            $de = $data->copy()->startOfDay();
            $ate = $data->copy()->addDays(7)->endOfDay();
            $periodo = [
                'de' => $de,
                'ate' => $ate,
                'anterior' => $data->copy()->subDays(8),
                'proxima' => $data->copy()->addDays(8),
                'titulo' => 'De '.$de->format('d/m').' até '.$ate->format('d/m/Y'),
            ];
        } else {
            $periodo = Periodo::calcular($modo, $data);

            // Intervalo exato do modo: a grade do mês da Periodo inclui dias de meses vizinhos.
            [$de, $ate] = match ($modo) {
                'dia' => [$data->copy()->startOfDay(), $data->copy()->endOfDay()],
                'semana' => [$data->copy()->startOfWeek(Carbon::MONDAY), $data->copy()->endOfWeek(Carbon::SUNDAY)],
                default => [$data->copy()->startOfMonth(), $data->copy()->endOfMonth()],
            };
        }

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

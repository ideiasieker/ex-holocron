<?php

namespace App\Http\Controllers;

use App\Enums\AcaoAuditoria;
use App\Enums\MostrarEtiquetaEm;
use App\Enums\PrioridadeTarefa;
use App\Enums\SituacaoTarefa;
use App\Http\Requests\TarefaRequest;
use App\Models\Atendimento;
use App\Models\Caso;
use App\Models\Etiqueta;
use App\Models\ListaTarefa;
use App\Models\Processo;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\Auditoria;
use App\Services\Tarefas;
use App\Support\CpfCnpj;
use App\Support\Exportacao;
use App\Support\OrdenarLista;
use App\Support\Periodo;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use LogicException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tarefas: lista e kanban, cadastro, ficha e edição (núcleo D-42 a D-54;
 * D44; especificação 8.1).
 */
class TarefaController extends Controller
{
    public function __construct(private Tarefas $tarefas) {}

    public function index(Request $request): View|Response|StreamedResponse|BinaryFileResponse
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'grupo' => ['nullable', 'in:a_concluir,concluidas,canceladas,todas'],
            'responsavel' => ['nullable', 'array'],
            'responsavel.*' => ['integer'],
            'criado_por' => ['nullable', 'array'],
            'criado_por.*' => ['integer'],
            'lista' => ['nullable', 'integer'],
            'formato' => ['nullable', 'in:'.implode(',', Exportacao::FORMATOS)],
            'por_pagina' => ['nullable', 'in:10,25,50,100'],
            'status' => ['nullable', 'array'],
            'status.*' => ['in:'.collect(SituacaoTarefa::cases())->pluck('value')->implode(',')],
            'prioridade' => ['nullable', 'in:'.collect(PrioridadeTarefa::cases())->pluck('value')->implode(',')],
            'atrasadas' => ['nullable', 'in:1'],
            'etiqueta' => ['nullable', 'integer'],
            'exibir' => ['nullable', 'in:lista,kanban'],
            ...Periodo::regras($request->input('de')),
        ]);

        // Período por data da tarefa: lista (início e fim), dia, semana, mês ou ano; sem período, todas.
        // Lista sem período escolhido: do 1º dia ao último dia do ano vigente.
        $exibir = $filtros['exibir'] ?? 'lista';
        $modo = $filtros['modo'] ?? ($exibir === 'lista' ? 'lista' : 'todas');
        $periodo = $modo === 'todas' ? null : Periodo::calcular($modo, Carbon::parse($filtros['data'] ?? today())->startOfDay(), $filtros['de'] ?? null, $filtros['ate'] ?? null);

        $usuario = $request->user();
        $grupo = $filtros['grupo'] ?? 'a_concluir';
        $termo = trim((string) ($filtros['q'] ?? ''));
        $digitos = CpfCnpj::digitos($termo);

        $consulta = Tarefa::query()
            ->visiveisPara($usuario)
            ->with(['responsaveis', 'lista', 'processo', 'caso', 'atendimento', 'etiquetas'])
            ->when($filtros['etiqueta'] ?? null, fn (Builder $busca, $etiqueta) => $busca->comEtiqueta((int) $etiqueta))
            ->withCount('comentarios')
            // Busca por texto e por processo (número ou parte) (especificação 8.1).
            ->when(mb_strlen($termo) >= 2, fn (Builder $busca) => $busca->where(function (Builder $texto) use ($termo, $digitos): void {
                $texto->pesquisar($termo)
                    ->orWhereHas('processo.contatos', fn (Builder $contatos) => $contatos->pesquisar($termo))
                    ->orWhereHas('caso.contatos', fn (Builder $contatos) => $contatos->pesquisar($termo));

                if (strlen($digitos) >= 4) {
                    $texto->orWhereHas('processo', fn (Builder $processo) => $processo->where('numero_cnj', 'like', "%{$digitos}%"));
                }
            }))
            ->when($grupo === 'a_concluir', fn (Builder $busca) => $busca->whereIn('situacao', Tarefa::aConcluir()))
            ->when($grupo === 'concluidas', fn (Builder $busca) => $busca->where('situacao', SituacaoTarefa::Concluida))
            ->when($grupo === 'canceladas', fn (Builder $busca) => $busca->where('situacao', SituacaoTarefa::Cancelada))
            ->when(filled($filtros['responsavel'] ?? null), fn (Builder $busca) => $busca->whereHas('responsaveis', fn (Builder $r) => $r->whereIn('users.id', $filtros['responsavel'])))
            ->when(filled($filtros['criado_por'] ?? null), fn (Builder $busca) => $busca->whereIn('criado_por', $filtros['criado_por']))
            ->when($filtros['lista'] ?? null, fn (Builder $busca, $lista) => $busca->where('lista_id', (int) $lista))
            ->when(filled($filtros['status'] ?? null), fn (Builder $busca) => $busca->whereIn('situacao', $filtros['status']))
            ->when($filtros['prioridade'] ?? null, fn (Builder $busca, string $prioridade) => $busca->where('prioridade', $prioridade))
            ->when($filtros['atrasadas'] ?? null, fn (Builder $busca) => $busca->whereIn('situacao', [SituacaoTarefa::Pendente, SituacaoTarefa::EmAndamento])->whereDate('data', '<', today()))
            ->when($periodo, fn (Builder $busca) => $busca->whereBetween('data', [$periodo['de']->toDateString(), $periodo['ate']->toDateString()]));

        $consulta = OrdenarLista::aplicar($consulta, $request, [
            'tarefa' => 'tarefas.descricao',
            'status' => 'tarefas.situacao',
            'prioridade' => "case tarefas.prioridade when 'urgente' then 0 when 'alta' then 1 when 'media' then 2 else 3 end",
            'data' => 'tarefas.data',
            'processo' => 'tarefas.processo_id',
            'lista' => 'tarefas.lista_id',
        ], 'data');

        // Exportação da lista com os filtros atuais, sem paginação. Fica na auditoria.
        if (Exportacao::formato($request) !== null && $exibir !== 'kanban') {
            app(Auditoria::class)->registrar(acao: AcaoAuditoria::Exportar, entidade: 'tarefas', dadosDepois: ['filtros' => $filtros]);

            $linhas = $consulta->get()->map(fn (Tarefa $tarefa): array => [
                $tarefa->descricao,
                $tarefa->situacao->rotulo(),
                $tarefa->prioridade?->rotulo(),
                $tarefa->data?->format('d/m/Y'),
                $tarefa->responsaveis->pluck('name')->implode(', '),
                $tarefa->processo?->numeroCnjFormatado() ?? $tarefa->caso?->descricao,
                $tarefa->lista?->nome,
            ])->all();

            return Exportacao::responder(Exportacao::formato($request), 'tarefas-'.now()->format('Y-m-d-His'), 'Tarefas', ['Tarefa', 'Status', 'Prioridade', 'Data', 'Responsáveis', 'Processo ou caso', 'Lista'], $linhas);
        }

        return view('tarefas.index', [
            // O kanban mostra até 200 tarefas; a lista pagina.
            'tarefas' => $exibir === 'kanban' ? $consulta->limit(200)->get() : $consulta->paginate((int) ($filtros['por_pagina'] ?? 25))->withQueryString(),
            'filtros' => $filtros,
            'grupo' => $grupo,
            'exibir' => $exibir,
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'listas' => ListaTarefa::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
            'statusOpcoes' => collect(SituacaoTarefa::cases())->mapWithKeys(fn (SituacaoTarefa $situacao): array => [$situacao->value => $situacao->rotulo()])->all(),
            'prioridades' => PrioridadeTarefa::cases(),
            'etiquetas' => Etiqueta::ativas(MostrarEtiquetaEm::Tarefa),
            'modo' => $modo,
            'periodo' => $periodo,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('tarefas.criar');

        $tarefa = new Tarefa([
            'data' => today(),
            'prioridade' => PrioridadeTarefa::Media,
        ]);
        $responsaveis = [$request->user()->id];

        // Próxima tarefa da mesma sequência (núcleo D-46): mesmo vínculo, lista e responsáveis.
        $anterior = filled($request->query('anterior'))
            ? Tarefa::query()->where('codigo_publico', $request->query('anterior'))->first()
            : null;

        if ($anterior !== null && $anterior->visivelPara($request->user())) {
            $tarefa->fill($anterior->only(['lista_id', 'prioridade', 'processo_id', 'caso_id', 'atendimento_id']));
            $responsaveis = $anterior->responsaveis()->pluck('users.id')->all();
        } else {
            $anterior = null;
        }

        // Atalho a partir de processo, caso ou atendimento.
        foreach (['processo' => Processo::class, 'caso' => Caso::class, 'atendimento' => Atendimento::class] as $tipo => $classe) {
            if (filled($request->query($tipo)) && $anterior === null) {
                $registro = $classe::query()->where('codigo_publico', $request->query($tipo))->first();

                if ($registro !== null) {
                    $tarefa->{$tipo.'_id'} = $registro->id;
                }
            }
        }

        return view('tarefas.form', [...$this->dadosDoFormulario($tarefa, $responsaveis), 'anterior' => $anterior]);
    }

    public function store(TarefaRequest $request): RedirectResponse
    {
        $this->exigirVinculoVisivel($request->dadosDaTarefa());

        try {
            $tarefa = DB::transaction(function () use ($request): Tarefa {
                $anteriorId = $request->validated('tarefa_anterior_id');

                $tarefa = $this->tarefas->criar([
                    ...$request->dadosDaTarefa(),
                    'lista_id' => $this->listaEscolhida($request),
                    'tarefa_anterior_id' => $anteriorId,
                ], $request->responsaveis(), $request->user());
                Etiqueta::sincronizar($tarefa, $request);

                return $tarefa;
            });
        } catch (LogicException $erro) {
            return back()->withErrors(['lista_nova' => $erro->getMessage()])->withInput();
        }

        return redirect()->route('tarefas.show', $tarefa)->with('status', 'Tarefa criada.');
    }

    public function show(Request $request, Tarefa $tarefa): View
    {
        $this->exigirVisivel($request->user(), $tarefa);

        $tarefa->load([
            'responsaveis',
            'lista',
            'processo',
            'caso',
            'atendimento.contatos',
            'prazo',
            'tarefaAnterior',
            'criador',
            'concluidaPor',
            'comentarios' => fn ($comentarios) => $comentarios->whereNull('resposta_a_id')->with(['autor', 'respostas.autor'])->oldest(),
        ]);

        $usuario = $request->user();
        $conferente = $usuario->can('conferir-tarefas');
        $responsavel = $tarefa->responsaveis->contains('id', $usuario->id);

        return view('tarefas.show', [
            'tarefa' => $tarefa,
            'proximas' => Tarefa::query()->where('tarefa_anterior_id', $tarefa->id)->get(),
            'pode' => [
                'iniciar' => $responsavel && $tarefa->situacao === SituacaoTarefa::Pendente,
                'feita' => $responsavel && in_array($tarefa->situacao, [SituacaoTarefa::Pendente, SituacaoTarefa::EmAndamento], true),
                'pendente' => $tarefa->situacao === SituacaoTarefa::Feita && ($responsavel || $tarefa->criado_por === $usuario->id || $conferente),
                'concluir' => $conferente && $tarefa->situacao === SituacaoTarefa::Feita,
                'reabrir' => $conferente && $tarefa->situacao === SituacaoTarefa::Concluida,
                'cancelar' => ! $tarefa->encerrada() && ($tarefa->criado_por === $usuario->id || $conferente),
                'editar' => ! $tarefa->encerrada() && $usuario->can('tarefas.editar'),
            ],
            'sugerirProxima' => (bool) $request->session()->get('sugerir_proxima'),
        ]);
    }

    public function edit(Request $request, Tarefa $tarefa): View|RedirectResponse
    {
        Gate::authorize('tarefas.editar');
        $this->exigirVisivel($request->user(), $tarefa);

        if ($tarefa->encerrada()) {
            return redirect()->route('tarefas.show', $tarefa)->withErrors(['acao' => 'Tarefa concluída ou cancelada não é editada.']);
        }

        return view('tarefas.form', [...$this->dadosDoFormulario($tarefa, $tarefa->responsaveis()->pluck('users.id')->all()), 'anterior' => null]);
    }

    public function update(TarefaRequest $request, Tarefa $tarefa): RedirectResponse
    {
        $this->exigirVisivel($request->user(), $tarefa);
        $this->exigirVinculoVisivel($request->dadosDaTarefa());

        try {
            DB::transaction(function () use ($tarefa, $request): void {
                $this->tarefas->atualizar($tarefa, [...$request->dadosDaTarefa(), 'lista_id' => $this->listaEscolhida($request)], $request->responsaveis());
                Etiqueta::sincronizar($tarefa, $request);
            });
        } catch (LogicException $erro) {
            return back()->withErrors(['lista_nova' => $erro->getMessage()])->withInput();
        }

        return redirect()->route('tarefas.show', $tarefa)->with('status', 'Tarefa atualizada.');
    }

    public function destroy(Request $request, Tarefa $tarefa): RedirectResponse
    {
        Gate::authorize('tarefas.excluir');
        $this->exigirVisivel($request->user(), $tarefa);

        $motivo = $request->validate(
            ['motivo' => ['required', 'string', 'max:500']],
            ['motivo.required' => 'Informe o motivo da exclusão.'],
        )['motivo'];

        $tarefa->excluir($motivo);

        return redirect()->route('tarefas.index')->with('status', 'Tarefa excluída.');
    }

    /**
     * Só se vincula a processo ou caso que a pessoa pode ver.
     *
     * @param  array<string, mixed>  $dados
     */
    private function exigirVinculoVisivel(array $dados): void
    {
        if ($dados['processo_id'] !== null) {
            Gate::authorize('ver-registro', Processo::query()->findOrFail($dados['processo_id']));
        }

        if ($dados['caso_id'] !== null) {
            Gate::authorize('ver-registro', Caso::query()->findOrFail($dados['caso_id']));
        }
    }

    /**
     * Todas as tarefas vão para a lista única do escritório (Tarefas da Equipe).
     */
    private function listaEscolhida(TarefaRequest $request): int
    {
        return ListaTarefa::unica()->id;
    }

    private function exigirVisivel(User $usuario, Tarefa $tarefa): void
    {
        if (! $tarefa->visivelPara($usuario)) {
            throw new AuthorizationException('Esta tarefa é de um processo ou caso restrito.');
        }
    }

    /**
     * @param  list<int>  $responsaveis
     * @return array<string, mixed>
     */
    private function dadosDoFormulario(Tarefa $tarefa, array $responsaveis): array
    {
        $tipo = match (true) {
            $tarefa->processo_id !== null => 'processo',
            $tarefa->caso_id !== null => 'caso',
            $tarefa->atendimento_id !== null => 'atendimento',
            default => 'nenhum',
        };

        $vinculo = match ($tipo) {
            'processo' => Processo::query()->find($tarefa->processo_id),
            'caso' => Caso::query()->find($tarefa->caso_id),
            'atendimento' => Atendimento::query()->with('contatos')->find($tarefa->atendimento_id),
            default => null,
        };

        return [
            'tarefa' => $tarefa,
            'vinculoTipo' => old('vinculo_tipo', $tipo),
            'vinculo' => $vinculo ? ['id' => $vinculo->id, 'nome' => self::nomeDoVinculo($vinculo)] : null,
            'responsaveis' => array_map('intval', (array) old('responsaveis', $responsaveis)),
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'listas' => ListaTarefa::query()
                ->where(fn (Builder $consulta) => $consulta->where('ativo', true)->orWhere('id', $tarefa->lista_id))
                ->orderBy('nome')
                ->get(['id', 'nome']),
            'prioridades' => PrioridadeTarefa::cases(),
        ];
    }

    public static function nomeDoVinculo(Processo|Caso|Atendimento $registro): string
    {
        return match (true) {
            $registro instanceof Processo => 'Processo '.($registro->numeroCnjFormatado() ?? 'extrajudicial · '.Str::limit((string) $registro->objeto, 40)),
            $registro instanceof Caso => 'Caso · '.Str::limit($registro->descricao, 60),
            default => 'Atendimento de '.($registro->realizado_em?->format('d/m/Y') ?? '—').' · '.($registro->contatos->first()?->nome ?? ''),
        };
    }
}

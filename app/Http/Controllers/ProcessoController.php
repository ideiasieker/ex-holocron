<?php

namespace App\Http\Controllers;

use App\Enums\AcaoAuditoria;
use App\Enums\EtapaProcesso;
use App\Enums\FontePublicacao;
use App\Enums\InstanciaProcesso;
use App\Enums\LadoAdvogado;
use App\Enums\MostrarEtiquetaEm;
use App\Enums\NivelAcesso;
use App\Enums\Perfil;
use App\Enums\PerfilContato;
use App\Enums\SituacaoLancamento;
use App\Enums\SituacaoProcesso;
use App\Enums\SituacaoRateio;
use App\Enums\TipoBeneficiario;
use App\Enums\TipoLancamento;
use App\Enums\TipoPessoa;
use App\Enums\TipoProcesso;
use App\Enums\TipoVinculoProcesso;
use App\Http\Requests\ProcessoRequest;
use App\Models\Area;
use App\Models\Atendimento;
use App\Models\ClasseProcessual;
use App\Models\Contato;
use App\Models\Equipe;
use App\Models\Etiqueta;
use App\Models\Evento;
use App\Models\Lancamento;
use App\Models\LancamentoRateio;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Models\Qualificacao;
use App\Models\RegraRateio;
use App\Models\User;
use App\Services\Auditoria;
use App\Services\Processos;
use App\Services\RegistrosAcesso;
use App\Support\Exportacao;
use App\Support\NormalizadorBusca;
use App\Support\NumeroCnj;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Processos: lista, processo direto, ficha e edição (núcleo D-55 a D-67,
 * D-17a; D39).
 */
class ProcessoController extends Controller
{
    /**
     * Fases sugeridas (especificação 8.1). O campo aceita outras.
     */
    public const FASES = ['Produção', 'Protocolado', 'Acompanhamento'];

    /**
     * Papéis sugeridos (especificação 8.1). O papel é livre (D-65).
     */
    public const PAPEIS = ['Responsável', 'Advogado', 'Estagiário'];

    public function __construct(private Processos $processos) {}

    public function index(Request $request, Auditoria $auditoria): View|Response|StreamedResponse|BinaryFileResponse
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', 'array'],
            'tipo.*' => ['in:judicial,extrajudicial'],
            'etapa' => ['nullable', 'in:fazer,em_andamento,concluido'],
            'natureza' => ['nullable', 'in:caso,processo'],
            'etapa.*' => ['in:'.collect(EtapaProcesso::cases())->pluck('value')->implode(',')],
            'status' => ['nullable', 'in:ativos,encerrados'],
            'responsavel' => ['nullable', 'array'],
            'responsavel.*' => ['integer'],
            'area' => ['nullable', 'array'],
            'area.*' => ['integer'],
            'criado_por' => ['nullable', 'integer'],
            'mov_tipo' => ['nullable', 'in:ultima_movimentacao,sem_movimentacao,cadastrados,distribuidos'],
            'mov_de' => ['nullable', 'date'],
            'mov_ate' => ['nullable', 'date', 'after_or_equal:mov_de'],
            'buscar_por' => ['nullable', 'in:responsavel,cliente,equipe'],
            'buscar_termo' => ['nullable', 'string', 'max:100'],
            'grau' => ['nullable', 'in:1grau,2grau,superior,supremo'],
            'importantes' => ['nullable', 'in:1'],
            'incompletos' => ['nullable', 'in:1'],
            'favoritos' => ['nullable', 'in:1'],
            'apensos' => ['nullable', 'in:1'],
            'vinculo' => ['nullable', 'in:recurso,desdobramento,apenso'],
            'etiqueta' => ['nullable', 'integer'],
            'etiquetas' => ['nullable', 'array'],
            'etiquetas.*' => ['integer'],
            'ordem' => ['nullable', 'in:numero,acao,area,tribunal,tipo,situacao,etapa,titulo,cliente,pasta,foro,movimentacao,estrela,consulta,etiquetas'],
            'direcao' => ['nullable', 'in:asc,desc'],
            'formato' => ['nullable', 'in:'.implode(',', Exportacao::FORMATOS)],
        ]);

        $usuario = $request->user();
        $termo = trim((string) ($filtros['q'] ?? ''));
        $digitos = NormalizadorBusca::digitosDoNumero($termo);

        $consulta = Processo::query()
            ->visiveisPara($usuario)
            ->with(['contatos', 'responsaveis', 'area', 'vinculoDeOrigem', 'vinculados.processo', 'etiquetas', 'monitoramento'])
            ->when($filtros['etiqueta'] ?? null, fn (Builder $consulta, $etiqueta) => $consulta->comEtiqueta((int) $etiqueta))
            ->when(! empty($filtros['etiquetas'] ?? null), fn (Builder $consulta) => $consulta->comQualquerEtiqueta(array_map('intval', $filtros['etiquetas'])))
            // Processo que tem recurso, desdobramento ou apenso, como principal ou como vinculado.
            ->when(filled($filtros['vinculo'] ?? null), fn (Builder $consulta) => $consulta->where(fn (Builder $vinculos) => $vinculos
                ->whereHas('vinculados', fn (Builder $ligados) => $ligados->where('tipo', $filtros['vinculo']))
                ->orWhereHas('vinculoDeOrigem', fn (Builder $ligados) => $ligados->where('tipo', $filtros['vinculo']))))
            ->withExists(['marcadoComoImportantePor as importante' => fn (Builder $marcacoes) => $marcacoes->whereKey($usuario->id)])
            ->when(mb_strlen($termo) >= 2, fn (Builder $consulta) => $consulta->where(function (Builder $busca) use ($termo, $digitos): void {
                $busca->pesquisar($termo)
                    ->orWhereHas('contatos', fn (Builder $contatos) => $contatos->pesquisarNomeOuPasta($termo));

                if (strlen($digitos) >= 4) {
                    $busca->orWhere('numero_cnj', 'like', "%{$digitos}%");
                }
            }))
            // Filtros de marcação múltipla: qualquer um dos valores marcados.
            ->when(filled($filtros['tipo'] ?? null), fn (Builder $consulta) => $consulta->whereIn('tipo', $filtros['tipo']))
            ->when(filled($filtros['etapa'] ?? null), fn (Builder $consulta) => $consulta->where('etapa', $filtros['etapa']))
            // Caso é o processo na etapa Fazer; Processo são as demais (etapa 14).
            ->when(($filtros['natureza'] ?? null) === 'caso', fn (Builder $consulta) => $consulta->where('etapa', EtapaProcesso::Fazer))
            ->when(($filtros['natureza'] ?? null) === 'processo', fn (Builder $consulta) => $consulta->where('etapa', '!=', EtapaProcesso::Fazer))
            ->when(($filtros['status'] ?? null) === 'ativos', fn (Builder $consulta) => $consulta->where('etapa', '!=', EtapaProcesso::Concluido))
            ->when(($filtros['status'] ?? null) === 'encerrados', fn (Builder $consulta) => $consulta->where('etapa', EtapaProcesso::Concluido))
            ->when(filled($filtros['mov_tipo'] ?? null), fn (Builder $consulta) => $this->filtrarPorMovimentacao($consulta, $filtros))
            ->when(filled($filtros['mov_de'] ?? null) || filled($filtros['mov_ate'] ?? null), fn (Builder $consulta) => $this->filtrarPorData($consulta, $filtros))
            ->when(filled($filtros['buscar_por'] ?? null) && filled($filtros['buscar_termo'] ?? null), fn (Builder $consulta) => $this->filtrarPorBusca($consulta, $filtros))
            ->when(filled($filtros['grau'] ?? null), fn (Builder $consulta) => $consulta->where('instancia', $filtros['grau']))
            ->when(filled($filtros['responsavel'] ?? null), fn (Builder $consulta) => $consulta->whereHas('responsaveis', fn (Builder $responsaveis) => $responsaveis->whereIn('users.id', $filtros['responsavel'])))
            ->when(filled($filtros['area'] ?? null), fn (Builder $consulta) => $consulta->whereIn('area_id', $filtros['area']))
            ->when(filled($filtros['criado_por'] ?? null), fn (Builder $consulta) => $consulta->where('criado_por', (int) $filtros['criado_por']))
            ->when($filtros['importantes'] ?? null, fn (Builder $consulta) => $consulta->whereHas('marcadoComoImportantePor', fn (Builder $marcacoes) => $marcacoes->whereKey($usuario->id)))
            ->when($filtros['incompletos'] ?? null, fn (Builder $consulta) => $consulta->whereNull('area_id'))
            ->when($filtros['favoritos'] ?? null, fn (Builder $consulta) => $consulta->whereHas('favoritadoPor', fn (Builder $favoritos) => $favoritos->whereKey($usuario->id)))
            ->tap(fn (Builder $ordenavel) => $this->ordenar($ordenavel, $filtros['ordem'] ?? null, $filtros['direcao'] ?? 'asc'));

        // Exportação com os mesmos filtros e ordem, sem paginação (D-109). Fica na auditoria.
        if (Exportacao::formato($request) !== null) {
            $auditoria->registrar(acao: AcaoAuditoria::Exportar, entidade: 'processos', dadosDepois: ['filtros' => $filtros]);

            return $this->exportar(Exportacao::formato($request), $consulta->get());
        }

        $processos = $consulta->paginate(25)->withQueryString();

        return view('processos.index', [
            'processos' => $processos,
            'filtros' => $filtros,
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'areas' => Area::query()->orderBy('nome')->get(['id', 'nome']),
            'situacoes' => SituacaoProcesso::cases(),
            'etapas' => EtapaProcesso::cases(),
            'etiquetas' => Etiqueta::ativas(MostrarEtiquetaEm::Processo),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('processos.criar');

        $cliente = filled($request->query('contato'))
            ? Contato::query()->where('codigo_publico', $request->query('contato'))->first()
            : null;

        $processo = new Processo(['tipo' => TipoProcesso::Judicial, 'situacao' => SituacaoProcesso::Ativo, 'nivel_acesso' => NivelAcesso::Publico]);
        $responsaveis = [$request->user()->id => null];

        // Recurso, desdobramento ou apenso novo: começa com cliente, área, acesso e equipe da origem.
        $origem = filled($request->query('origem'))
            ? Processo::query()->where('codigo_publico', $request->query('origem'))->first()
            : null;
        $tipoVinculo = TipoVinculoProcesso::tryFrom((string) $request->query('vinculo'));

        if ($origem !== null && $tipoVinculo !== null && Gate::allows('ver-registro', $origem)) {
            $processo->fill($origem->only(['area_id', 'nivel_acesso', 'equipe_id', 'tribunal', 'tipo_acao', 'segredo_justica']));
            $cliente ??= $origem->contatos()->wherePivot('principal', true)->first() ?? $origem->contatos()->first();
            $responsaveis = $origem->responsaveis()->get()->mapWithKeys(fn (User $usuario): array => [$usuario->id => $usuario->pivot->papel])->all();
        } else {
            $origem = null;
            $tipoVinculo = null;
        }

        // Atendimento que vira processo: traz o objeto e o cliente; o vínculo é gravado ao salvar.
        $atendimentoOrigem = filled($request->query('atendimento'))
            ? Atendimento::query()->naoConvertidos()->where('codigo_publico', $request->query('atendimento'))->first()
            : null;

        if ($atendimentoOrigem !== null) {
            $processo->fill(['objeto' => $atendimentoOrigem->descricao]);
            $cliente ??= $atendimentoOrigem->contatos()->first();
        }

        // Dados vindos da consulta nos tribunais: só preenchem o formulário. Vale quando a pessoa salvar.
        $processo->fill(array_filter([
            'numero_cnj' => NumeroCnj::normalizar((string) $request->query('numero_cnj')),
            'tribunal' => Str::limit(trim((string) $request->query('tribunal')), 30, ''),
            'orgao_julgador' => Str::limit(trim((string) $request->query('orgao_julgador')), 255, ''),
            'tipo_acao' => Str::limit(trim((string) $request->query('tipo_acao')), 255, ''),
        ], fn ($valor): bool => filled($valor)));

        return view('processos.form', [
            ...$this->dadosDoFormulario($processo, $responsaveis, $cliente),
            'origem' => $origem,
            'tipoVinculo' => $tipoVinculo,
            'atendimentoOrigem' => $atendimentoOrigem,
        ]);
    }

    public function store(ProcessoRequest $request): RedirectResponse
    {
        $origem = $request->origemDoVinculo();

        if ($origem !== null) {
            Gate::authorize('ver-registro', $origem);
        }

        $processo = DB::transaction(function () use ($request, $origem): Processo {
            $clientes = $this->contatosNaOrdem($request->validated('cliente_id') ? [$request->validated('cliente_id')] : [], $request->validated('clientes') ?? [])
                ->merge($this->contatosNovos($request->validated('clientes_novos') ?? [], PerfilContato::Cliente))
                ->values();
            $outros = $this->contatosNaOrdem([], $request->validated('outros_envolvidos') ?? [])
                ->merge($this->contatosNovos($request->validated('outros_novos') ?? [], PerfilContato::Contato))
                ->values();

            $principal = $clientes->shift();

            $processo = $this->processos->abrir(
                $principal,
                $request->dadosDoProcesso(),
                $request->responsaveis(),
                Qualificacao::find($request->validated('qualificacao_cliente_id')),
                $clientes->all(),
                $outros->all(),
                Qualificacao::find($request->validated('qualificacao_outros_id')),
            );

            Etiqueta::sincronizar($processo, $request);

            if (filled($request->validated('atendimento_codigo'))) {
                $atendimento = Atendimento::query()->naoConvertidos()->where('codigo_publico', $request->validated('atendimento_codigo'))->first();
                $atendimento?->forceFill(['processo_id' => $processo->id])->save();
                $processo->forceFill(['atendimento_id' => $atendimento?->id])->save();
            }

            if ($origem !== null) {
                $this->processos->vincularProcessos($origem, $processo, TipoVinculoProcesso::from($request->validated('vinculo_tipo')), null, $request->user());
            }

            return $processo;
        });

        return redirect()->route('processos.show', $processo)->with('status', 'Processo cadastrado.');
    }

    /**
     * Seletor de processo: até 10 que o usuário pode ver, a partir do 2º caractere.
     */
    public function buscar(Request $request): JsonResponse
    {
        $termo = trim((string) $request->query('q'));

        if (mb_strlen($termo) < 2) {
            return response()->json(['resultados' => []]);
        }

        $digitos = NormalizadorBusca::digitosDoNumero($termo);

        $processos = Processo::query()
            ->visiveisPara($request->user())
            ->with('contatos')
            ->where(function (Builder $busca) use ($termo, $digitos): void {
                $busca->pesquisar($termo)->orWhereHas('contatos', fn (Builder $contatos) => $contatos->pesquisarNomeOuPasta($termo));

                if (strlen($digitos) >= 4) {
                    $busca->orWhere('numero_cnj', 'like', "%{$digitos}%");
                }
            })
            ->latest('id')
            ->limit(10)
            ->get();

        return response()->json([
            'resultados' => $processos->map(fn (Processo $processo): array => [
                'id' => $processo->id,
                'nome' => $processo->numeroCnjFormatado() ?? 'Extrajudicial · '.Str::limit((string) $processo->objeto, 40),
                'detalhe' => collect([
                    ($processo->contatos->firstWhere('pivot.principal', true) ?? $processo->contatos->first())?->nome,
                    $processo->tipo_acao,
                ])->filter()->implode(' · '),
            ]),
        ]);
    }

    public function show(Request $request, Processo $processo, RegistrosAcesso $acessos): View
    {
        $usuario = $request->user();

        // Processo restrito: confere a permissão e registra o acesso (núcleo D-66, D-67).
        $acessos->abrir($processo, $usuario);

        $processo->load([
            'contatos',
            'responsaveis',
            'advogados.usuario',
            'area',
            'classe',
            'equipe',
            'regraRateio',
            'andamentos',
            'tarefas.responsaveis',
            'prazos.estado',
            'prazos.responsavel',
            'audiencias',
            'vinculados.processo.contatos',
            'vinculoDeOrigem.principal',
        ]);

        // Histórico: andamentos, publicações, tarefas, eventos, prazos e audiências, do mais recente ao mais antigo.
        // Cada item vira um array: data, descrição, conteúdo, fonte, usuário e, quando houver, o link de abertura.
        $linhaDoTempo = collect()
            ->concat($processo->andamentos->map(fn ($andamento): array => [
                'data' => $andamento->data,
                'descricao' => 'Movimentação',
                'conteudo' => Str::limit((string) $andamento->descricao, 160),
                'fonte' => $andamento->fonte === FontePublicacao::Manual ? 'Manual' : $andamento->fonte->rotulo(),
                'usuario' => $andamento->criador?->name ?? ($andamento->fonte === FontePublicacao::Manual ? '—' : $andamento->fonte->rotulo()),
                'link' => route('processos.andamentos.show', [$processo, $andamento]),
            ]))
            ->concat($processo->publicacoes()->get()->map(fn (Publicacao $publicacao): array => [
                'data' => $publicacao->data_disponibilizacao ?? $publicacao->coletado_em,
                'descricao' => $publicacao->tipo_ato ?: 'Publicação',
                'conteudo' => Str::limit((string) $publicacao->conteudo, 160),
                'fonte' => $publicacao->fonte->rotulo(),
                'usuario' => $publicacao->fonte->rotulo(),
                'link' => route('publicacoes.show', $publicacao),
            ]))
            ->concat($processo->tarefas->map(fn ($tarefa): array => [
                'data' => $tarefa->data,
                'descricao' => 'Tarefa',
                'conteudo' => (string) $tarefa->descricao,
                'fonte' => 'Sistema',
                'usuario' => $tarefa->criador?->name ?? 'Sistema',
                'link' => null,
            ]))
            ->concat(Evento::query()->where('processo_id', $processo->id)->with('criador')->get()->map(fn ($evento): array => [
                'data' => $evento->inicio,
                'descricao' => 'Evento',
                'conteudo' => (string) $evento->titulo,
                'fonte' => 'Sistema',
                'usuario' => $evento->criador?->name ?? 'Sistema',
                'link' => null,
            ]))
            ->concat($processo->prazos->map(fn ($prazo): array => [
                'data' => $prazo->data_fim,
                'descricao' => 'Prazo',
                'conteudo' => (string) $prazo->descricao,
                'fonte' => 'Sistema',
                'usuario' => 'Sistema',
                'link' => null,
            ]))
            ->concat($processo->audiencias->map(fn ($audiencia): array => [
                'data' => $audiencia->data_hora,
                'descricao' => 'Audiência',
                'conteudo' => (string) ($audiencia->local ?: 'Audiência'),
                'fonte' => 'Sistema',
                'usuario' => 'Sistema',
                'link' => null,
            ]))
            ->concat($processo->linhaDoTempo()->with('usuario:id,name')->get()->map(fn ($evento): array => [
                'data' => $evento->ocorrido_em,
                'descricao' => $evento->tipo->rotulo(),
                'conteudo' => (string) $evento->descricao,
                'fonte' => 'Sistema',
                'usuario' => $evento->usuario?->name ?? 'Sistema',
                'link' => null,
            ]))
            ->filter(fn (array $item): bool => $item['data'] !== null)
            ->sortByDesc(fn (array $item): int => $item['data']->timestamp)
            ->values();

        return view('processos.show', [
            'processo' => $processo,
            'linhaDoTempo' => $linhaDoTempo,
            'resumoFinanceiro' => $this->resumoFinanceiro($processo, auth()->user()),
            'importante' => $processo->marcadoComoImportantePor()->whereKey($usuario->id)->exists(),
            'favorito' => $processo->favoritadoPor()->whereKey($usuario->id)->exists(),
            'qualificacoes' => Qualificacao::withTrashed()->orderBy('nome')->get(),
            'lados' => LadoAdvogado::cases(),
            'tiposVinculo' => TipoVinculoProcesso::cases(),
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'monitoramento' => $processo->monitoramento,
            'lancamentos' => Gate::allows('financeiro.acessar')
                ? Lancamento::query()->where('processo_id', $processo->id)->orderByDesc('data_competencia')->orderByDesc('id')->limit(50)->get()
                : null,
        ]);
    }

    public function edit(Processo $processo): View
    {
        Gate::authorize('processos.editar');
        Gate::authorize('ver-registro', $processo);

        return view('processos.form', $this->dadosDoFormulario(
            $processo,
            $processo->responsaveis()->get()->mapWithKeys(fn (User $usuario): array => [$usuario->id => $usuario->pivot->papel])->all(),
        ));
    }

    public function update(ProcessoRequest $request, Processo $processo): RedirectResponse
    {
        Gate::authorize('ver-registro', $processo);

        DB::transaction(function () use ($processo, $request): void {
            $this->processos->atualizar($processo, $request->dadosDoProcesso(), $request->responsaveis(), $request->user());
            Etiqueta::sincronizar($processo, $request);
        });

        return redirect()->route('processos.show', $processo)->with('status', 'Processo atualizado.');
    }

    public function destroy(Request $request, Processo $processo): RedirectResponse
    {
        Gate::authorize('processos.excluir');
        Gate::authorize('ver-registro', $processo);

        $motivo = $request->validate(
            ['motivo' => ['required', 'string', 'max:500']],
            ['motivo.required' => 'Informe o motivo da exclusão.'],
        )['motivo'];

        $processo->excluir($motivo);

        return redirect()->route('processos.index')->with('status', 'Processo excluído.');
    }

    /**
     * @param  array<int, ?string>  $responsaveis  id do usuário => papel
     * @return array<string, mixed>
     */
    private function dadosDoFormulario(Processo $processo, array $responsaveis, ?Contato $cliente = null): array
    {
        if (old('cliente_id')) {
            $cliente = Contato::query()->find(old('cliente_id'));
        }

        if (is_array(old('responsaveis'))) {
            $papeis = (array) old('papeis', []);
            $responsaveis = collect(old('responsaveis'))->mapWithKeys(fn ($id): array => [(int) $id => $papeis[$id] ?? null])->all();
        }

        return [
            'qualificacoes' => Qualificacao::query()->where('ativo', true)->orderBy('nome')->get(),
            'processo' => $processo,
            'cliente' => $cliente,
            'responsaveis' => $responsaveis,
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'areas' => Area::query()
                ->where(fn (Builder $consulta) => $consulta->where('ativo', true)->orWhere('id', $processo->area_id))
                ->orderBy('nome')
                ->get(['id', 'nome']),
            'classes' => ClasseProcessual::query()
                ->where(fn (Builder $consulta) => $consulta->where('ativo', true)->orWhere('id', $processo->classe_id))
                ->orderBy('nome')
                ->get(['id', 'nome']),
            'equipes' => Equipe::query()
                ->where(fn (Builder $consulta) => $consulta->where('ativo', true)->orWhere('id', $processo->equipe_id))
                ->orderBy('nome')
                ->get(['id', 'nome']),
            'regras' => RegraRateio::query()
                ->where(fn (Builder $consulta) => $consulta->where('ativo', true)->orWhere('id', $processo->regra_rateio_id))
                ->orderBy('nome')
                ->get(['id', 'nome']),
            // Tipo de ação é texto livre, com as entradas já usadas como sugestão (D-60).
            'tiposAcao' => Processo::query()->whereNotNull('tipo_acao')->distinct()->orderBy('tipo_acao')->limit(200)->pluck('tipo_acao'),
            'fases' => self::FASES,
            'papeis' => self::PAPEIS,
            'tipos' => TipoProcesso::cases(),
            'instancias' => InstanciaProcesso::cases(),
            'situacoes' => SituacaoProcesso::cases(),
            'etapas' => EtapaProcesso::cases(),
            'niveis' => NivelAcesso::cases(),
        ];
    }

    /**
     * Ordena a lista pelas colunas exibidas. Sem coluna válida, usa o mais recente.
     */
    /**
     * Período escolhido no filtro avançado: [início, fim], ou null quando não há período.
     *
     * @param  array<string, mixed>  $filtros
     * @return array{0: Carbon, 1: Carbon}|null
     */
    /**
     * Movimentação: andamento no período, sem andamento, cadastrado ou distribuído no período, ou encerrado no período.
     *
     * @param  array<string, mixed>  $filtros
     */
    private function filtrarPorMovimentacao(Builder $consulta, array $filtros): Builder
    {
        return match ($filtros['mov_tipo']) {
            'ultima_movimentacao' => $consulta->whereHas('andamentos'),
            'sem_movimentacao' => $consulta->whereDoesntHave('andamentos'),
            'cadastrados' => $consulta,
            'distribuidos' => $consulta->whereNotNull('data_distribuicao'),
        };
    }

    /**
     * De/Até sobre a data escolhida: criação, última movimentação ou edição do processo.
     *
     * @param  array<string, mixed>  $filtros
     */
    private function filtrarPorData(Builder $consulta, array $filtros): Builder
    {
        $de = filled($filtros['mov_de'] ?? null) ? Carbon::parse($filtros['mov_de'])->startOfDay() : null;
        $ate = filled($filtros['mov_ate'] ?? null) ? Carbon::parse($filtros['mov_ate'])->endOfDay() : null;

        // Quem casa com o intervalo em pelo menos uma das três datas: criação, edição ou última movimentação.
        return $consulta->where(function (Builder $datas) use ($de, $ate): void {
            $datas->where(fn (Builder $criacao) => $this->entreDatas($criacao, 'created_at', $de, $ate))
                ->orWhere(fn (Builder $edicao) => $this->entreDatas($edicao, 'updated_at', $de, $ate))
                ->orWhereHas('andamentos', fn (Builder $andamentos) => $this->entreDatas($andamentos, 'data', $de, $ate));
        });
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function entreDatas(Builder $consulta, string $coluna, ?Carbon $de, ?Carbon $ate): Builder
    {
        return $consulta
            ->when($de, fn (Builder $c) => $c->where($coluna, '>=', $de))
            ->when($ate, fn (Builder $c) => $c->where($coluna, '<=', $ate));
    }

    /**
     * Busca por responsável, cliente ou equipe.
     *
     * @param  array<string, mixed>  $filtros
     */
    private function filtrarPorBusca(Builder $consulta, array $filtros): Builder
    {
        $like = '%'.addcslashes(trim((string) $filtros['buscar_termo']), '%_\\').'%';

        return match ($filtros['buscar_por']) {
            'responsavel' => $consulta->whereHas('responsaveis', fn (Builder $responsaveis) => $responsaveis->where('name', 'like', $like)),
            'cliente' => $consulta->whereHas('contatos', fn (Builder $contatos) => $contatos->where('nome', 'like', $like)),
            'equipe' => $consulta->whereHas('responsaveis', fn (Builder $responsaveis) => $responsaveis->whereHas('equipes', fn (Builder $equipes) => $equipes->where('nome', 'like', $like))),
        };
    }

    /**
     * Totais de honorários e despesas do processo para a aba Resumo.
     * Faturado = já pago; a faturar = lançado e ainda não pago (cancelados ficam de fora).
     * Quem não vê o financeiro vê só a sua parte do rateio, e só em honorários.
     *
     * @return array{honorarios: array{faturado: float, a_faturar: float, total: float}, despesas: array{faturado: float, a_faturar: float, total: float}}
     */
    private function resumoFinanceiro(Processo $processo, User $usuario): array
    {
        $vaiVerTudo = $usuario->can('financeiro.acessar') || $usuario->perfil === Perfil::AdvogadoPrincipal;
        $lancamentos = Lancamento::query()
            ->where('processo_id', $processo->id)
            ->where('situacao', '!=', SituacaoLancamento::Cancelado)
            ->get();

        $zerado = ['faturado' => 0.0, 'a_faturar' => 0.0, 'total' => 0.0];
        $montar = function (float $faturado, float $aFaturar): array {
            return ['faturado' => $faturado, 'a_faturar' => $aFaturar, 'total' => $faturado + $aFaturar];
        };

        if ($vaiVerTudo) {
            $honorarios = $lancamentos->where('honorario', true);
            $despesas = $lancamentos->where('tipo', TipoLancamento::Despesa);

            return [
                'honorarios' => $montar(
                    (float) $honorarios->where('situacao', SituacaoLancamento::Pago)->sum('valor'),
                    (float) $honorarios->where('situacao', '!=', SituacaoLancamento::Pago)->sum('valor'),
                ),
                'despesas' => $montar(
                    (float) $despesas->where('situacao', SituacaoLancamento::Pago)->sum('valor'),
                    (float) $despesas->where('situacao', '!=', SituacaoLancamento::Pago)->sum('valor'),
                ),
            ];
        }

        // Usuário comum: só a parte dele no rateio dos honorários do processo.
        $parte = LancamentoRateio::query()
            ->whereIn('lancamento_id', $lancamentos->where('honorario', true)->pluck('id'))
            ->where('beneficiario_tipo', TipoBeneficiario::Usuario)
            ->where('beneficiario_id', $usuario->id)
            ->get();

        if ($parte->isEmpty()) {
            return ['honorarios' => $zerado, 'despesas' => $zerado];
        }

        return [
            'honorarios' => $montar(
                (float) $parte->where('situacao', SituacaoRateio::Pago)->sum('valor_aplicado'),
                (float) $parte->where('situacao', '!=', SituacaoRateio::Pago)->sum('valor_aplicado'),
            ),
            'despesas' => $zerado,
        ];
    }

    private function ordenar(Builder $consulta, ?string $ordem, string $direcao): Builder
    {
        if ($ordem === 'area') {
            $consulta->addSelect(['area_nome' => Area::query()->select('nome')->whereColumn('areas.id', 'processos.area_id')->limit(1)]);

            return $consulta->orderBy('area_nome', $direcao)->orderByDesc('id');
        }

        if ($ordem === 'cliente') {
            $consulta->addSelect(['cliente_nome' => DB::table('processo_contato')
                ->join('contatos', 'contatos.id', '=', 'processo_contato.contato_id')
                ->select('contatos.nome')
                ->whereColumn('processo_contato.processo_id', 'processos.id')
                ->orderByDesc('processo_contato.principal')
                ->limit(1)]);

            return $consulta->orderBy('cliente_nome', $direcao)->orderByDesc('id');
        }

        if ($ordem === 'movimentacao') {
            $consulta->addSelect(['ultima_movimentacao_em' => DB::table('andamentos')
                ->selectRaw('max(data)')
                ->whereColumn('andamentos.processo_id', 'processos.id')]);

            return $consulta->orderBy('ultima_movimentacao_em', $direcao)->orderByDesc('id');
        }

        if ($ordem === 'estrela') {
            $consulta->addSelect(['marcado' => DB::table('processo_importante')
                ->selectRaw('count(*)')
                ->whereColumn('processo_importante.processo_id', 'processos.id')
                ->where('processo_importante.usuario_id', auth()->id())]);

            return $consulta->orderBy('marcado', $direcao)->orderByDesc('id');
        }

        if ($ordem === 'etiquetas') {
            $consulta->addSelect(['primeira_etiqueta' => DB::table('etiquetaveis')
                ->join('etiquetas', 'etiquetas.id', '=', 'etiquetaveis.etiqueta_id')
                ->select('etiquetas.nome')
                ->where('etiquetaveis.etiquetavel_type', Processo::class)
                ->whereColumn('etiquetaveis.etiquetavel_id', 'processos.id')
                ->orderBy('etiquetas.nome')
                ->limit(1)]);

            return $consulta->orderBy('primeira_etiqueta', $direcao)->orderByDesc('id');
        }

        if ($ordem === 'consulta') {
            $consulta->addSelect(['monitorado' => DB::table('processos_monitorados')
                ->select('ativo')
                ->whereColumn('processos_monitorados.processo_id', 'processos.id')
                ->limit(1)]);

            return $consulta->orderBy('monitorado', $direcao)->orderByDesc('id');
        }

        $colunas = ['titulo' => 'tipo_acao', 'numero' => 'numero_cnj', 'pasta' => 'codigo_pasta', 'foro' => 'orgao_julgador', 'acao' => 'tipo_acao', 'tribunal' => 'tribunal', 'tipo' => 'tipo', 'situacao' => 'situacao', 'etapa' => 'etapa'];

        if (! isset($colunas[$ordem])) {
            return $consulta->latest('id');
        }

        return $consulta->orderBy($colunas[$ordem], $direcao)->orderByDesc('id');
    }

    /**
     * Exporta a lista atual no formato pedido (CSV, Excel, PDF, Word ou impressão).
     */
    private function exportar(string $formato, Collection $processos): Response|StreamedResponse|BinaryFileResponse
    {
        $linhas = $processos->map(function (Processo $processo): array {
            $cliente = $processo->contatos->firstWhere('pivot.principal', true) ?? $processo->contatos->first();

            return [
                $processo->numeroCnjFormatado() ?? 'Extrajudicial',
                $cliente?->nome,
                $processo->tipo_acao,
                $processo->tribunal,
                $processo->area?->nome,
                $processo->responsaveis->pluck('name')->implode(', '),
                $processo->tipo?->rotulo(),
                $processo->situacao->rotulo(),
            ];
        })->all();

        return Exportacao::responder($formato, 'processos-'.now()->format('Y-m-d-His'), 'Processos', ['Número CNJ', 'Cliente', 'Ação', 'Tribunal', 'Área', 'Responsáveis', 'Tipo', 'Situação'], $linhas);
    }

    /**
     * Contatos existentes, na ordem em que foram escolhidos (sem repetir).
     *
     * @param  list<int|string>  $primeiros
     * @param  list<int|string>  $ids
     * @return Collection<int, Contato>
     */
    private function contatosNaOrdem(array $primeiros, array $ids): Collection
    {
        $ordem = array_values(array_unique(array_map('intval', array_filter([...$primeiros, ...$ids], fn ($id) => filled($id)))));

        if ($ordem === []) {
            return collect();
        }

        return Contato::query()
            ->whereIn('id', $ordem)
            ->get()
            ->sortBy(fn (Contato $contato): int => (int) array_search($contato->id, $ordem, true))
            ->values();
    }

    /**
     * Cria contatos a partir de nomes digitados que não existem no cadastro.
     *
     * @param  list<string>  $nomes
     * @return Collection<int, Contato>
     */
    private function contatosNovos(array $nomes, PerfilContato $perfil): Collection
    {
        return collect($nomes)
            ->map(fn ($nome): string => trim((string) $nome))
            ->filter()
            ->unique()
            ->map(fn (string $nome): Contato => Contato::query()->create([
                'nome' => $nome,
                'tipo_pessoa' => TipoPessoa::Fisica,
                'perfil' => $perfil,
            ]))
            ->values();
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\ModalidadeAtendimento;
use App\Enums\MostrarEtiquetaEm;
use App\Enums\ResultadoAtendimento;
use App\Enums\SituacaoDocumentoSolicitado;
use App\Enums\SituacaoEvento;
use App\Enums\TipoHonorario;
use App\Http\Requests\AtendimentoRequest;
use App\Models\Area;
use App\Models\Atendimento;
use App\Models\Contato;
use App\Models\Etiqueta;
use App\Models\Evento;
use App\Models\FormaPagamento;
use App\Models\User;
use App\Services\Atendimentos;
use App\Services\MeetAtendimento;
use App\Services\Tarefas;
use App\Support\DiasUteis;
use App\Support\Dinheiro;
use App\Support\Exportacao;
use App\Support\OrdenarLista;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Atendimento: lista, registro e ficha (núcleo D-77 a D-89; especificação 8.1).
 */
class AtendimentoController extends Controller
{
    public function __construct(private Atendimentos $atendimentos) {}

    public function index(Request $request): View|Response|BinaryFileResponse|StreamedResponse
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'responsavel' => ['nullable', 'array'],
            'responsavel.*' => ['integer'],
            'modalidade' => ['nullable', 'in:presencial,virtual'],
            'resultado' => ['nullable', 'in:sem_resultado,'.collect(ResultadoAtendimento::cases())->pluck('value')->implode(',')],
            'gravacao' => ['nullable', 'in:pendente'],
            'convertidos' => ['nullable', 'in:1'],
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date', 'after_or_equal:de'],
            'por_pagina' => ['nullable', 'in:10,25,50,100'],
            'etiqueta' => ['nullable', 'integer'],
            'etiquetas' => ['nullable', 'array'],
            'etiquetas.*' => ['integer'],
            'formato' => ['nullable', 'in:'.implode(',', Exportacao::FORMATOS)],
        ]);

        $termo = trim((string) ($filtros['q'] ?? ''));

        // D40: o filtro Convertidos mostra os atendimentos que já geraram processo.
        $consulta = Atendimento::query()
            ->when($filtros['convertidos'] ?? null, fn (Builder $consulta) => $consulta->whereHas('processo'), fn (Builder $consulta) => $consulta->naoConvertidos())
            ->with(['contatos', 'responsaveis', 'area', 'propostas', 'etiquetas', 'evento'])
            ->when($filtros['etiqueta'] ?? null, fn (Builder $consulta, $etiqueta) => $consulta->comEtiqueta((int) $etiqueta))
            ->when(! empty($filtros['etiquetas'] ?? null), fn (Builder $consulta) => $consulta->comQualquerEtiqueta(array_map('intval', $filtros['etiquetas'])))
            ->when(mb_strlen($termo) >= 2, fn (Builder $consulta) => $consulta->where(fn (Builder $busca) => $busca
                ->pesquisar($termo)
                ->orWhereHas('contatos', fn (Builder $contatos) => $contatos->pesquisar($termo))))
            ->when(filled($filtros['responsavel'] ?? null), fn (Builder $consulta) => $consulta->whereHas('responsaveis', fn (Builder $responsaveis) => $responsaveis->whereIn('users.id', $filtros['responsavel'])))
            ->when($filtros['modalidade'] ?? null, fn (Builder $consulta, string $modalidade) => $consulta->where('modalidade', $modalidade))
            ->when($filtros['resultado'] ?? null, fn (Builder $consulta, string $resultado) => $resultado === 'sem_resultado'
                ? $consulta->whereNull('resultado')
                : $consulta->where('resultado', $resultado))
            ->when(($filtros['gravacao'] ?? null) === 'pendente', fn (Builder $consulta) => $consulta
                ->where('modalidade', ModalidadeAtendimento::Virtual)
                ->where(fn (Builder $semLink) => $semLink->whereNull('link_gravacao')->orWhere('link_gravacao', '')))
            ->when(filled($filtros['de'] ?? null), fn (Builder $consulta) => $consulta->whereDate('realizado_em', '>=', $filtros['de']))
            ->when(filled($filtros['ate'] ?? null), fn (Builder $consulta) => $consulta->whereDate('realizado_em', '<=', $filtros['ate']));

        $consulta = OrdenarLista::aplicar($consulta, $request, [
            // Mesma regra de dataDeReferencia(): realização, depois a data marcada no evento, depois o cadastro.
            'data' => '(coalesce(atendimentos.realizado_em, (select eventos.inicio from eventos where eventos.atendimento_id = atendimentos.id and eventos.deleted_at is null limit 1), atendimentos.created_at))',
            'contato' => '(select contatos.nome from atendimento_contato inner join contatos on contatos.id = atendimento_contato.contato_id where atendimento_contato.atendimento_id = atendimentos.id order by atendimento_contato.principal desc, contatos.id limit 1)',
            'assunto' => 'atendimentos.descricao',
            'responsaveis' => '(select users.name from atendimento_usuario inner join users on users.id = atendimento_usuario.usuario_id where atendimento_usuario.atendimento_id = atendimentos.id order by users.name limit 1)',
            'situacao' => 'atendimentos.resultado',
        ], 'data', 'desc');

        if (($formato = Exportacao::formato($request)) !== null) {
            $linhas = $consulta->get()->map(fn (Atendimento $atendimento): array => [
                $atendimento->realizado_em?->format('d/m/Y H:i'),
                $atendimento->contatoPrincipal()?->nome,
                $atendimento->descricao,
                $atendimento->modalidade?->rotulo(),
                $atendimento->responsaveis->pluck('name')->implode(', '),
                $atendimento->resultado?->rotulo() ?? 'Sem resultado',
            ])->all();

            return Exportacao::responder($formato, 'atendimentos-'.now()->format('Y-m-d-His'), 'Atendimentos', ['Data', 'Contato', 'Assunto', 'Modalidade', 'Responsáveis', 'Resultado'], $linhas);
        }

        $atendimentos = $consulta->paginate((int) ($filtros['por_pagina'] ?? 25))->withQueryString();

        return view('atendimentos.index', [
            'atendimentos' => $atendimentos,
            'pendencias' => Evento::query()
                ->visiveisPara($request->user())
                ->where('situacao', SituacaoEvento::Agendado)
                ->whereNull('atendimento_id')
                ->whereNotNull('contato_id')
                ->where('inicio', '<', now())
                ->with('contato:id,nome,codigo_publico')
                ->orderBy('inicio')
                ->limit(100)
                ->get(),
            'etiquetas' => Etiqueta::ativas(MostrarEtiquetaEm::Atendimento),
            'filtros' => $filtros,
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'resultados' => ResultadoAtendimento::cases(),
        ]);
    }

    /**
     * Seletor de atendimento: busca pelo contato ou pelo assunto, até 10.
     */
    public function buscar(Request $request): JsonResponse
    {
        $termo = trim((string) $request->query('q'));

        if (mb_strlen($termo) < 2) {
            return response()->json(['resultados' => []]);
        }

        $atendimentos = Atendimento::query()
            ->with('contatos')
            ->where(fn (Builder $busca) => $busca->pesquisar($termo)->orWhereHas('contatos', fn (Builder $contatos) => $contatos->pesquisar($termo)))
            ->orderByDesc('realizado_em')
            ->limit(10)
            ->get();

        return response()->json([
            'resultados' => $atendimentos->map(fn (Atendimento $atendimento): array => [
                'id' => $atendimento->id,
                'nome' => 'Atendimento de '.($atendimento->realizado_em?->format('d/m/Y') ?? '—').' · '.(($atendimento->contatos->firstWhere('pivot.principal', true) ?? $atendimento->contatos->first())?->nome ?? ''),
                'detalhe' => Str::limit($atendimento->descricao, 80),
            ]),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('atendimento.criar');

        $atendimento = new Atendimento([
            'realizado_em' => now()->startOfMinute(),
            'modalidade' => ModalidadeAtendimento::Presencial,
        ]);

        // Atalho da ficha do contato: o atendimento já começa com ele.
        $contato = filled($request->query('contato'))
            ? Contato::query()->where('codigo_publico', $request->query('contato'))->first()
            : null;

        // Atalho da agenda: registrar o atendimento de um compromisso em aberto.
        $evento = filled($request->query('evento'))
            ? Evento::query()->visiveisPara($request->user())->whereKey((int) $request->query('evento'))->first()
            : null;
        $contato = $evento?->contato ?? $contato;

        return view('atendimentos.form', [
            ...$this->dadosDoFormulario(
                $atendimento,
                $contato ? collect([$contato]) : collect(),
                $contato?->id,
                [$request->user()->id],
            ),
            'eventoId' => $evento?->id,
        ]);
    }

    public function store(AtendimentoRequest $request, MeetAtendimento $meet, Tarefas $tarefas): RedirectResponse
    {
        $atendimento = $this->atendimentos->criar(
            $request->dadosDoAtendimento(),
            $request->contatos(),
            $request->contatoPrincipal(),
            $request->responsaveis(),
        );
        Etiqueta::sincronizar($atendimento, $request);
        $this->vincularAoEvento($request, $atendimento);
        $erroMeet = $this->criarMeetSeSolicitado($request, $atendimento, $meet);

        // Documentos pedidos e registro preenchidos no cadastro entram junto com o atendimento.
        foreach (array_filter(array_map('trim', (array) $request->input('documentos', [])), fn (string $nome): bool => $nome !== '') as $nome) {
            $atendimento->documentos()->create(['nome' => $nome, 'situacao' => SituacaoDocumentoSolicitado::Solicitado]);
        }

        if (filled(trim((string) $request->input('registro')))) {
            $atendimento->registros()->create(['texto' => trim((string) $request->input('registro')), 'autor_id' => $request->user()->id]);
        }

        // Proposta e tarefa preenchidas no cadastro: mesma regra da ficha (validada em AtendimentoRequest).
        if (filled($request->input('proposta_valor'))) {
            $this->atendimentos->novaProposta($atendimento, [
                'tipo_honorario' => $request->input('proposta_tipo_honorario'),
                'valor' => Dinheiro::paraDecimal((string) $request->input('proposta_valor')),
                'forma_pagamento_id' => $request->input('proposta_forma_pagamento_id'),
                'condicoes' => $request->input('proposta_condicoes'),
            ], $request->user());
        }

        if (filled($request->input('tarefa_descricao'))) {
            $tarefas->criarTarefaDoAtendimento(
                $atendimento,
                (string) $request->input('tarefa_descricao'),
                Carbon::parse((string) $request->input('tarefa_data')),
                array_values(array_unique(array_map('intval', (array) $request->input('tarefa_responsaveis', [])))),
                $request->user(),
                $request->input('tarefa_detalhes'),
            );
        }

        // Tarefa é sugerida ao salvar, não obrigatória (D-81).
        return redirect()->route('atendimentos.show', $atendimento)
            ->with('status', 'Atendimento registrado.')
            ->with('sugerir_tarefa', true)
            ->with('erro_meet', $erroMeet);
    }

    public function show(Request $request, Atendimento $atendimento): View
    {
        $atendimento->load([
            'contatos.telefones',
            'contatos.emails',
            'responsaveis',
            'area',
            'propostas.autor',
            'documentos',
            'registros.autor',
            'tarefas.responsaveis',
            'etiquetas',
        ]);

        return view('atendimentos.show', [
            'atendimento' => $atendimento,
            'principal' => $atendimento->contatos->firstWhere('pivot.principal', true) ?? $atendimento->contatos->first(),
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'tiposHonorario' => TipoHonorario::cases(),
            'formasPagamento' => FormaPagamento::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome', 'tipo']),
            'areas' => Area::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
            'situacoesDocumento' => SituacaoDocumentoSolicitado::cases(),
            'camposEnvio' => Atendimentos::CAMPOS_ENVIO,
            'sugerirTarefa' => (bool) $request->session()->get('sugerir_tarefa'),
            'dataSugerida' => DiasUteis::somar(today(), 2),
        ]);
    }

    /**
     * Cria o link do Meet quando solicitado. Devolve a mensagem de erro, ou null se deu certo ou não foi pedido.
     */
    /**
     * Liga o atendimento ao compromisso em aberto da agenda e marca o compromisso como realizado.
     */
    private function vincularAoEvento(Request $request, Atendimento $atendimento): void
    {
        $eventoId = $request->input('evento_id');

        if (blank($eventoId)) {
            return;
        }

        $evento = Evento::query()
            ->visiveisPara($request->user())
            ->where('situacao', SituacaoEvento::Agendado)
            ->whereNull('atendimento_id')
            ->whereKey((int) $eventoId)
            ->first();

        $evento?->update(['atendimento_id' => $atendimento->id, 'situacao' => SituacaoEvento::Realizado]);
    }

    private function criarMeetSeSolicitado(AtendimentoRequest $request, Atendimento $atendimento, MeetAtendimento $meet): ?string
    {
        if ($atendimento->modalidade !== ModalidadeAtendimento::Virtual || filled($atendimento->link_meet) || blank($atendimento->realizado_em)) {
            return null;
        }

        try {
            $meet->criarPara($atendimento);
        } catch (RuntimeException $erro) {
            return $erro->getMessage();
        }

        return null;
    }

    /**
     * Converte o atendimento em processo: abre o cadastro de processo já preenchido. O vínculo é gravado ao salvar.
     */
    public function converter(Atendimento $atendimento): RedirectResponse
    {
        Gate::authorize('processos.criar');

        if ($atendimento->estaConvertido()) {
            return redirect()->route('processos.show', $atendimento->processo);
        }

        return redirect()->route('processos.create', array_filter([
            'atendimento' => $atendimento->codigo_publico,
            'contato' => $atendimento->contatos()->orderBy('atendimento_contato.id')->first()?->codigo_publico,
        ]));
    }

    public function edit(Atendimento $atendimento): View|RedirectResponse
    {
        Gate::authorize('atendimento.editar');

        if ($atendimento->estaConvertido()) {
            return redirect()->route('processos.show', $atendimento->processo)->with('status', 'Atendimento convertido em processo: a edição fica no processo.');
        }

        $atendimento->load(['contatos', 'responsaveis', 'etiquetas']);

        return view('atendimentos.form', $this->dadosDoFormulario(
            $atendimento,
            $atendimento->contatos,
            $atendimento->contatos->firstWhere('pivot.principal', true)?->id,
            $atendimento->responsaveis->pluck('id')->all(),
        ));
    }

    public function update(AtendimentoRequest $request, Atendimento $atendimento, MeetAtendimento $meet): RedirectResponse
    {
        abort_if($atendimento->estaConvertido(), 409, 'Atendimento convertido em processo.');

        $this->atendimentos->atualizar(
            $atendimento,
            $request->dadosDoAtendimento(),
            $request->contatos(),
            $request->contatoPrincipal(),
            $request->responsaveis(),
        );
        Etiqueta::sincronizar($atendimento, $request);
        $erroMeet = $this->criarMeetSeSolicitado($request, $atendimento->refresh(), $meet);

        // Sugere a tarefa de novo só enquanto o atendimento não tem nenhuma (D-81).
        return redirect()->route('atendimentos.show', $atendimento)
            ->with('status', 'Atendimento atualizado.')
            ->with('sugerir_tarefa', ! $atendimento->tarefas()->exists())
            ->with('erro_meet', $erroMeet);
    }

    public function destroy(Request $request, Atendimento $atendimento): RedirectResponse
    {
        Gate::authorize('atendimento.excluir');

        $motivo = $request->validate(
            ['motivo' => ['required', 'string', 'max:500']],
            ['motivo.required' => 'Informe o motivo da exclusão.'],
        )['motivo'];

        $atendimento->excluir($motivo);

        return redirect()->route('atendimentos.index')->with('status', 'Atendimento excluído.');
    }

    /**
     * @param  Collection<int, Contato>  $contatos
     * @param  list<int>  $responsaveis
     * @return array<string, mixed>
     */
    private function dadosDoFormulario(Atendimento $atendimento, Collection $contatos, ?int $principal, array $responsaveis): array
    {
        // Depois de um erro de validação, a tela volta com o que foi escolhido.
        $idsAntigos = old('contatos');

        if (is_array($idsAntigos)) {
            $contatos = Contato::query()->whereIn('id', array_filter($idsAntigos))->get();
            $principal = (int) old('contato_principal') ?: null;
        }

        return [
            'atendimento' => $atendimento,
            'contatosIniciais' => $contatos->map(fn (Contato $contato): array => ['id' => $contato->id, 'nome' => $contato->nome])->values()->all(),
            'principal' => $principal ?? $contatos->first()?->id,
            'responsaveis' => array_map('intval', (array) old('responsaveis', $responsaveis)),
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'areas' => Area::query()
                ->where(fn (Builder $consulta) => $consulta->where('ativo', true)->orWhere('id', $atendimento->area_id))
                ->orderBy('nome')
                ->get(['id', 'nome']),
            'modalidades' => ModalidadeAtendimento::cases(),
            'resultados' => ResultadoAtendimento::cases(),
        ];
    }
}

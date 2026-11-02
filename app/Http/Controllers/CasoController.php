<?php

namespace App\Http\Controllers;

use App\Enums\InstanciaProcesso;
use App\Enums\MostrarEtiquetaEm;
use App\Enums\NivelAcesso;
use App\Enums\Polo;
use App\Enums\SituacaoCaso;
use App\Enums\TipoProcesso;
use App\Http\Requests\CasoRequest;
use App\Models\Area;
use App\Models\Caso;
use App\Models\Contato;
use App\Models\Equipe;
use App\Models\Etiqueta;
use App\Models\Qualificacao;
use App\Models\RegraRateio;
use App\Models\User;
use App\Services\Casos;
use App\Services\RegistrosAcesso;
use App\Support\Exportacao;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Casos: lista com o filtro Convertidos, abertura direta, ficha e edição
 * (núcleo D-68 a D-76, D-23b; D39, D40).
 */
class CasoController extends Controller
{
    public function __construct(private Casos $casos) {}

    public function index(Request $request): View|Response|BinaryFileResponse|StreamedResponse
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'situacao' => ['nullable', 'in:'.collect(SituacaoCaso::cases())->pluck('value')->implode(',')],
            'convertidos' => ['nullable', 'in:sim,nao'],
            'formato' => ['nullable', 'in:'.implode(',', Exportacao::FORMATOS)],
            'responsavel' => ['nullable', 'integer'],
            'area' => ['nullable', 'integer'],
            'etiqueta' => ['nullable', 'integer'],
            'criado_por' => ['nullable', 'integer'],
        ]);

        $termo = trim((string) ($filtros['q'] ?? ''));

        // Concluídos e arquivados continuam na lista padrão (D-76).
        $casos = Caso::query()
            ->visiveisPara($request->user())
            ->with(['contatos', 'responsaveis', 'area', 'processo', 'etiquetas'])
            ->when($filtros['etiqueta'] ?? null, fn (Builder $consulta, $etiqueta) => $consulta->comEtiqueta((int) $etiqueta))
            ->when(mb_strlen($termo) >= 2, fn (Builder $consulta) => $consulta->where(fn (Builder $busca) => $busca
                ->pesquisar($termo)
                ->orWhereHas('contatos', fn (Builder $contatos) => $contatos->pesquisarNomeOuPasta($termo))))
            ->when($filtros['situacao'] ?? null, fn (Builder $consulta, string $situacao) => $consulta->where('situacao', $situacao))
            ->when(($filtros['convertidos'] ?? null) === 'sim', fn (Builder $consulta) => $consulta->whereNotNull('processo_id'))
            ->when(($filtros['convertidos'] ?? null) === 'nao', fn (Builder $consulta) => $consulta->whereNull('processo_id'))
            ->when($filtros['responsavel'] ?? null, fn (Builder $consulta, $usuario) => $consulta->whereHas('responsaveis', fn (Builder $responsaveis) => $responsaveis->whereKey((int) $usuario)))
            ->when($filtros['area'] ?? null, fn (Builder $consulta, $area) => $consulta->where('area_id', (int) $area))
            ->when($filtros['criado_por'] ?? null, fn (Builder $consulta, $autor) => $consulta->where('criado_por', (int) $autor))
            ->latest('id');

        if (($formato = Exportacao::formato($request)) !== null) {
            $linhas = $casos->get()->map(fn (Caso $caso): array => [
                $caso->descricao,
                $caso->contatos->firstWhere('pivot.principal', true)?->nome ?? $caso->contatos->first()?->nome,
                $caso->area?->nome,
                $caso->situacao->rotulo(),
                $caso->processo?->numeroCnjFormatado() ?? ($caso->processo ? 'Processo sem número' : 'Não convertido'),
                $caso->responsaveis->pluck('name')->implode(', '),
            ])->all();

            return Exportacao::responder($formato, 'casos-'.now()->format('Y-m-d-His'), 'Casos', ['Descrição', 'Cliente', 'Área', 'Situação', 'Processo', 'Responsáveis'], $linhas);
        }

        $casos = $casos->paginate(25)->withQueryString();

        return view('casos.index', [
            'casos' => $casos,
            'filtros' => $filtros,
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'areas' => Area::query()->orderBy('nome')->get(['id', 'nome']),
            'situacoes' => SituacaoCaso::cases(),
            'etiquetas' => Etiqueta::ativas(MostrarEtiquetaEm::Processo),
        ]);
    }

    /**
     * Seletor de caso: até 10 que o usuário pode ver, a partir do 2º caractere.
     */
    public function buscar(Request $request): JsonResponse
    {
        $termo = trim((string) $request->query('q'));

        if (mb_strlen($termo) < 2) {
            return response()->json(['resultados' => []]);
        }

        $casos = Caso::query()
            ->visiveisPara($request->user())
            ->with('contatos')
            ->where(fn (Builder $busca) => $busca->pesquisar($termo)->orWhereHas('contatos', fn (Builder $contatos) => $contatos->pesquisarNomeOuPasta($termo)))
            ->latest('id')
            ->limit(10)
            ->get();

        return response()->json([
            'resultados' => $casos->map(fn (Caso $caso): array => [
                'id' => $caso->id,
                'nome' => 'Caso · '.Str::limit($caso->descricao, 60),
                'detalhe' => collect([($caso->contatos->firstWhere('pivot.principal', true) ?? $caso->contatos->first())?->nome, $caso->situacao->rotulo()])->filter()->implode(' · '),
            ]),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('casos.criar');

        $cliente = filled($request->query('contato'))
            ? Contato::query()->where('codigo_publico', $request->query('contato'))->first()
            : null;

        return view('casos.form', $this->dadosDoFormulario(new Caso, [$request->user()->id], $cliente));
    }

    public function store(CasoRequest $request): RedirectResponse
    {
        $caso = $this->casos->abrir(
            Contato::query()->findOrFail($request->validated('cliente_id')),
            $request->dadosDoCaso(),
            $request->responsaveis(),
            Polo::tryFrom((string) $request->validated('polo_cliente')),
        );
        Etiqueta::sincronizar($caso, $request);

        return redirect()->route('casos.show', $caso)->with('status', 'Caso aberto.');
    }

    public function show(Request $request, Caso $caso, RegistrosAcesso $acessos): View
    {
        // Caso restrito: confere a permissão e registra o acesso (núcleo D-66, D-67).
        $acessos->abrir($caso, $request->user());

        $caso->load([
            'contatos',
            'responsaveis',
            'area',
            'equipe',
            'regraRateio',
            'atendimento',
            'processo',
            'convertidoPor',
            'historico.usuario',
            'tarefas.responsaveis',
            'etiquetas',
        ]);

        return view('casos.show', [
            'caso' => $caso,
            'qualificacoes' => Qualificacao::withTrashed()->orderBy('nome')->get(),
            'polos' => Polo::cases(),
            'areas' => Area::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
            'tiposProcesso' => TipoProcesso::cases(),
            'instancias' => InstanciaProcesso::cases(),
        ]);
    }

    public function edit(Caso $caso): View
    {
        Gate::authorize('casos.editar');
        Gate::authorize('ver-registro', $caso);

        return view('casos.form', $this->dadosDoFormulario($caso, $caso->responsaveis()->pluck('users.id')->all()));
    }

    public function update(CasoRequest $request, Caso $caso): RedirectResponse
    {
        Gate::authorize('ver-registro', $caso);

        $this->casos->atualizar($caso, $request->dadosDoCaso(), $request->responsaveis(), $request->user());
        Etiqueta::sincronizar($caso, $request);

        return redirect()->route('casos.show', $caso)->with('status', 'Caso atualizado.');
    }

    public function destroy(Request $request, Caso $caso): RedirectResponse
    {
        Gate::authorize('casos.excluir');
        Gate::authorize('ver-registro', $caso);

        $motivo = $request->validate(
            ['motivo' => ['required', 'string', 'max:500']],
            ['motivo.required' => 'Informe o motivo da exclusão.'],
        )['motivo'];

        $caso->excluir($motivo);

        return redirect()->route('casos.index')->with('status', 'Caso excluído.');
    }

    /**
     * @param  list<int>  $responsaveis
     * @return array<string, mixed>
     */
    private function dadosDoFormulario(Caso $caso, array $responsaveis, ?Contato $cliente = null): array
    {
        if (old('cliente_id')) {
            $cliente = Contato::query()->find(old('cliente_id'));
        }

        return [
            'caso' => $caso,
            'cliente' => $cliente,
            'responsaveis' => array_map('intval', (array) old('responsaveis', $responsaveis)),
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'areas' => Area::query()
                ->where(fn (Builder $consulta) => $consulta->where('ativo', true)->orWhere('id', $caso->area_id))
                ->orderBy('nome')
                ->get(['id', 'nome']),
            'equipes' => Equipe::query()
                ->where(fn (Builder $consulta) => $consulta->where('ativo', true)->orWhere('id', $caso->equipe_id))
                ->orderBy('nome')
                ->get(['id', 'nome']),
            'regras' => RegraRateio::query()
                ->where(fn (Builder $consulta) => $consulta->where('ativo', true)->orWhere('id', $caso->regra_rateio_id))
                ->orderBy('nome')
                ->get(['id', 'nome', 'escopo']),
            'situacoes' => SituacaoCaso::cases(),
            'niveis' => NivelAcesso::cases(),
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\InstanciaProcesso;
use App\Enums\LadoAdvogado;
use App\Enums\NivelAcesso;
use App\Enums\Polo;
use App\Enums\SituacaoProcesso;
use App\Enums\TipoProcesso;
use App\Http\Requests\ProcessoRequest;
use App\Models\Area;
use App\Models\ClasseProcessual;
use App\Models\Contato;
use App\Models\Equipe;
use App\Models\Processo;
use App\Models\Qualificacao;
use App\Models\RegraRateio;
use App\Models\User;
use App\Services\ConflitosDeInteresse;
use App\Services\Processos;
use App\Services\RegistrosAcesso;
use App\Support\CpfCnpj;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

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

    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', 'in:judicial,extrajudicial'],
            'situacao' => ['nullable', 'in:'.collect(SituacaoProcesso::cases())->pluck('value')->implode(',')],
            'responsavel' => ['nullable', 'integer'],
            'area' => ['nullable', 'integer'],
            'importantes' => ['nullable', 'in:1'],
        ]);

        $usuario = $request->user();
        $termo = trim((string) ($filtros['q'] ?? ''));
        $digitos = CpfCnpj::digitos($termo);

        $processos = Processo::query()
            ->visiveisPara($usuario)
            ->with(['contatos', 'responsaveis', 'area'])
            ->withExists(['marcadoComoImportantePor as importante' => fn (Builder $marcacoes) => $marcacoes->whereKey($usuario->id)])
            ->when(mb_strlen($termo) >= 2, fn (Builder $consulta) => $consulta->where(function (Builder $busca) use ($termo, $digitos): void {
                $busca->pesquisar($termo)
                    ->orWhereHas('contatos', fn (Builder $contatos) => $contatos->pesquisar($termo));

                if (strlen($digitos) >= 4) {
                    $busca->orWhere('numero_cnj', 'like', "%{$digitos}%");
                }
            }))
            ->when($filtros['tipo'] ?? null, fn (Builder $consulta, string $tipo) => $consulta->where('tipo', $tipo))
            ->when($filtros['situacao'] ?? null, fn (Builder $consulta, string $situacao) => $consulta->where('situacao', $situacao))
            ->when($filtros['responsavel'] ?? null, fn (Builder $consulta, $id) => $consulta->whereHas('responsaveis', fn (Builder $responsaveis) => $responsaveis->whereKey((int) $id)))
            ->when($filtros['area'] ?? null, fn (Builder $consulta, $area) => $consulta->where('area_id', (int) $area))
            ->when($filtros['importantes'] ?? null, fn (Builder $consulta) => $consulta->whereHas('marcadoComoImportantePor', fn (Builder $marcacoes) => $marcacoes->whereKey($usuario->id)))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('processos.index', [
            'processos' => $processos,
            'filtros' => $filtros,
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'areas' => Area::query()->orderBy('nome')->get(['id', 'nome']),
            'situacoes' => SituacaoProcesso::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('processos.criar');

        $cliente = filled($request->query('contato'))
            ? Contato::query()->where('codigo_publico', $request->query('contato'))->first()
            : null;

        return view('processos.form', $this->dadosDoFormulario(
            new Processo(['tipo' => TipoProcesso::Judicial, 'situacao' => SituacaoProcesso::Ativo, 'nivel_acesso' => NivelAcesso::Publico]),
            [$request->user()->id => null],
            $cliente,
        ));
    }

    public function store(ProcessoRequest $request): RedirectResponse
    {
        $processo = $this->processos->abrir(
            Contato::query()->findOrFail($request->validated('cliente_id')),
            $request->dadosDoProcesso(),
            $request->responsaveis(),
        );

        return redirect()->route('processos.show', $processo)->with('status', 'Processo cadastrado.');
    }

    public function show(Request $request, Processo $processo, RegistrosAcesso $acessos, ConflitosDeInteresse $conflitos): View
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
            'caso',
            'andamentos',
            'tarefas.responsaveis',
            'prazos.estado',
            'prazos.responsavel',
            'audiencias',
        ]);

        // Conflito de interesse: só alerta (núcleo D-17, D-17a).
        $alertas = $processo->contatos->unique('id')
            ->map(function (Contato $contato) use ($conflitos, $usuario): ?array {
                $envolvimentos = $conflitos->envolvimentos($contato);

                if ($envolvimentos['cliente']->isEmpty() || $envolvimentos['contraria']->isEmpty()) {
                    return null;
                }

                $nomes = fn ($registros): string => $registros
                    ->map(fn ($registro): string => $registro->visivelPara($usuario) ? $conflitos->nome($registro) : 'registro de acesso restrito')
                    ->implode('; ');

                return ['contato' => $contato, 'cliente' => $nomes($envolvimentos['cliente']), 'contraria' => $nomes($envolvimentos['contraria'])];
            })
            ->filter()
            ->values();

        return view('processos.show', [
            'processo' => $processo,
            'alertas' => $alertas,
            'importante' => $processo->marcadoComoImportantePor()->whereKey($usuario->id)->exists(),
            'qualificacoes' => Qualificacao::withTrashed()->orderBy('nome')->get(),
            'polos' => Polo::cases(),
            'lados' => LadoAdvogado::cases(),
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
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

        $this->processos->atualizar($processo, $request->dadosDoProcesso(), $request->responsaveis(), $request->user());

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
            'niveis' => NivelAcesso::cases(),
        ];
    }
}

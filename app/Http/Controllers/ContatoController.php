<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCivil;
use App\Enums\OrigemContato;
use App\Enums\PerfilContato;
use App\Enums\TipoChavePix;
use App\Enums\TipoPessoa;
use App\Http\Requests\ContatoRequest;
use App\Models\Contato;
use App\Models\Qualificacao;
use App\Models\Tratamento;
use App\Models\User;
use App\Services\CadastroContatos;
use App\Services\ConflitosDeInteresse;
use App\Support\CpfCnpj;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Contatos e Clientes (especificação 5 e 8.1; D37). Clientes é a mesma
 * lista, só com o perfil Cliente.
 */
class ContatoController extends Controller
{
    public function __construct(private CadastroContatos $cadastro) {}

    public function index(Request $request): View
    {
        return $this->lista($request, apenasClientes: false);
    }

    public function clientes(Request $request): View
    {
        Gate::authorize('clientes.acessar');

        return $this->lista($request, apenasClientes: true);
    }

    public function create(Request $request): View
    {
        Gate::authorize('contatos.criar');

        $contato = new Contato([
            'tipo_pessoa' => TipoPessoa::tryFrom((string) $request->query('tipo')) ?? TipoPessoa::Fisica,
            'ativo' => true,
        ]);

        return view('contatos.form', $this->dadosDoFormulario($contato));
    }

    public function store(ContatoRequest $request): RedirectResponse
    {
        $contato = $this->cadastro->criar($request->dadosDoContato());

        return redirect()->route('contatos.show', $contato)->with('status', "Contato \"{$contato->nome}\" cadastrado.");
    }

    public function show(Request $request, Contato $contato): View
    {
        $usuario = $request->user();
        $contato->load(['telefones', 'emails', 'enderecos', 'tratamento', 'indicadoPor', 'responsavel', 'pessoaJuridica', 'pessoasDeContato', 'responsavelEspolio']);

        // Casos e processos restritos só aparecem para quem pode vê-los (D-66).
        $processos = $contato->processos()->with('responsaveis')->orderByDesc('processos.id')->get()
            ->filter(fn ($processo): bool => $processo->visivelPara($usuario))->values();
        $casos = $contato->casos()->with('responsaveis')->orderByDesc('casos.id')->get()
            ->filter(fn ($caso): bool => $caso->visivelPara($usuario))->values();

        // Conflito de interesse: só alerta (núcleo D-17, D-17a). Registro restrito aparece sem o nome.
        $conflitos = app(ConflitosDeInteresse::class);
        $envolvimentos = $conflitos->envolvimentos($contato);
        $nomes = fn ($registros): string => $registros
            ->map(fn ($registro): string => $registro->visivelPara($usuario) ? $conflitos->nome($registro) : 'registro de acesso restrito')
            ->implode('; ');

        return view('contatos.show', [
            'conflito' => $envolvimentos['cliente']->isNotEmpty() && $envolvimentos['contraria']->isNotEmpty()
                ? ['cliente' => $nomes($envolvimentos['cliente']), 'contraria' => $nomes($envolvimentos['contraria'])]
                : null,
            'contato' => $contato,
            'atendimentos' => $contato->atendimentos()->orderByDesc('atendimentos.id')->get(),
            'casos' => $casos,
            'processos' => $processos,
            'qualificacoes' => Qualificacao::withTrashed()->pluck('nome', 'id'),
            'notificacoes' => DatabaseNotification::query()
                ->where('notifiable_type', $usuario->getMorphClass())
                ->where('notifiable_id', $usuario->id)
                ->where('data->contato_id', $contato->id)
                ->latest()
                ->limit(50)
                ->get(),
        ]);
    }

    public function edit(Contato $contato): View
    {
        Gate::authorize('contatos.editar');

        $contato->load(['telefones', 'emails', 'enderecos', 'indicadoPor', 'pessoaJuridica', 'responsavelEspolio']);

        return view('contatos.form', $this->dadosDoFormulario($contato));
    }

    public function update(ContatoRequest $request, Contato $contato): RedirectResponse
    {
        $this->cadastro->atualizar($contato, $request->dadosDoContato());

        return redirect()->route('contatos.show', $contato)->with('status', 'Contato atualizado.');
    }

    public function destroy(Request $request, Contato $contato): RedirectResponse
    {
        Gate::authorize('contatos.excluir');

        $motivo = $request->validate(
            ['motivo' => ['required', 'string', 'max:500']],
            ['motivo.required' => 'Informe o motivo da exclusão.'],
        )['motivo'];

        $contato->excluir($motivo);

        return redirect()->route('contatos.index')->with('status', "Contato \"{$contato->nome}\" excluído.");
    }

    /**
     * Seletor de contato dos formulários: até 10 resultados, a partir do 2º caractere.
     */
    public function buscar(Request $request): JsonResponse
    {
        $termo = trim((string) $request->query('q'));
        $tipo = TipoPessoa::tryFrom((string) $request->query('tipo'));

        if (mb_strlen($termo) < 2) {
            return response()->json(['resultados' => []]);
        }

        $contatos = $this->filtrarPorTermo(Contato::query(), $termo)
            ->when($tipo, fn (Builder $consulta) => $consulta->where('tipo_pessoa', $tipo))
            ->orderBy('nome')
            ->limit(10)
            ->get();

        return response()->json([
            'resultados' => $contatos->map(fn (Contato $contato): array => [
                'id' => $contato->id,
                'nome' => $contato->nome,
                'detalhe' => collect([$contato->tipo_pessoa->rotulo(), $contato->cpfCnpjFormatado()])->filter()->implode(' · '),
            ]),
        ]);
    }

    private function lista(Request $request, bool $apenasClientes): View
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', 'in:pf,pj'],
            'perfil' => ['nullable', 'in:contato,cliente'],
            'situacao' => ['nullable', 'in:ativos,inativos,todos'],
            'ordem' => ['nullable', 'in:nome,recentes'],
        ]);

        $consulta = $this->filtrarPorTermo(Contato::query(), (string) ($filtros['q'] ?? ''))
            ->with(['telefones', 'emails'])
            ->when($filtros['tipo'] ?? null, fn (Builder $consulta, string $tipo) => $consulta->where('tipo_pessoa', $tipo))
            ->when($apenasClientes, fn (Builder $consulta) => $consulta->where('perfil', PerfilContato::Cliente))
            ->when(! $apenasClientes && ($filtros['perfil'] ?? null), fn (Builder $consulta) => $consulta->where('perfil', $filtros['perfil']))
            ->when(($filtros['situacao'] ?? 'ativos') !== 'todos', fn (Builder $consulta) => $consulta->where('ativo', ($filtros['situacao'] ?? 'ativos') === 'ativos'));

        ($filtros['ordem'] ?? 'nome') === 'recentes' ? $consulta->latest('id') : $consulta->orderBy('nome');

        return view('contatos.index', [
            'contatos' => $consulta->paginate(25)->withQueryString(),
            'filtros' => $filtros,
            'apenasClientes' => $apenasClientes,
        ]);
    }

    /**
     * Busca por nome ou nome fantasia (sem acento), CPF ou CNPJ, e-mail e telefone.
     *
     * @param  Builder<Contato>  $consulta
     * @return Builder<Contato>
     */
    private function filtrarPorTermo(Builder $consulta, string $termo): Builder
    {
        $termo = trim($termo);

        if (mb_strlen($termo) < 2) {
            return $consulta;
        }

        $digitos = CpfCnpj::digitos($termo);

        return $consulta->where(function (Builder $busca) use ($termo, $digitos): void {
            $busca->pesquisar($termo)
                ->orWhereHas('emails', fn (Builder $emails) => $emails->where('email', 'like', '%'.mb_strtolower($termo).'%'));

            if (strlen($digitos) >= 3) {
                $busca->orWhere('cpf_cnpj', 'like', "%{$digitos}%")
                    ->orWhereHas('telefones', fn (Builder $telefones) => $telefones->where('numero', 'like', "%{$digitos}%"));
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function dadosDoFormulario(Contato $contato): array
    {
        return [
            'contato' => $contato,
            'tratamentos' => Tratamento::query()
                ->where(fn (Builder $consulta) => $consulta->where('ativo', true)->orWhere('id', $contato->tratamento_id))
                ->orderBy('nome')
                ->get(),
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'origens' => OrigemContato::cases(),
            'estadosCivis' => EstadoCivil::cases(),
            'tiposChavePix' => TipoChavePix::cases(),
        ];
    }
}

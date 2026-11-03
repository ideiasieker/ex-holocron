<?php

namespace App\Http\Controllers;

use App\Enums\AcaoAuditoria;
use App\Enums\EstadoCivil;
use App\Enums\OrigemContato;
use App\Enums\PerfilContato;
use App\Enums\TipoChavePix;
use App\Enums\TipoPessoa;
use App\Http\Requests\ContatoRequest;
use App\Models\Contato;
use App\Models\Etiqueta;
use App\Models\Qualificacao;
use App\Models\TipoEmail;
use App\Models\TipoEndereco;
use App\Models\TipoTelefone;
use App\Models\Tratamento;
use App\Models\User;
use App\Services\Auditoria;
use App\Services\CadastroContatos;
use App\Services\ConflitosDeInteresse;
use App\Support\Exportacao;
use App\Support\NormalizadorBusca;
use App\Support\OrdenarLista;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Contatos e Clientes (especificação 5 e 8.1; D37). Clientes é a mesma
 * lista, só com o perfil Cliente.
 */
class ContatoController extends Controller
{
    public function __construct(private CadastroContatos $cadastro) {}

    public function index(Request $request): View|Response|StreamedResponse|BinaryFileResponse
    {
        return $this->lista($request, apenasClientes: false);
    }

    public function clientes(Request $request): View|Response|StreamedResponse|BinaryFileResponse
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
        Etiqueta::sincronizar($contato, $request);

        return redirect()->route('contatos.show', $contato)->with('status', "Contato \"{$contato->nome}\" cadastrado.");
    }

    public function show(Request $request, Contato $contato): View
    {
        $usuario = $request->user();
        $contato->load(['telefones', 'emails', 'enderecos', 'tratamento', 'indicadoPor', 'responsavel', 'pessoaJuridica', 'empresas', 'pessoasDeContato', 'responsavelEspolio']);

        // Casos e processos restritos só aparecem para quem pode vê-los (D-66).
        $processos = $contato->processos()->with('responsaveis')->orderByDesc('processos.id')->get()
            ->filter(fn ($processo): bool => $processo->visivelPara($usuario))->values();
        $casos = $contato->casos()->with('responsaveis')->orderByDesc('casos.id')->get()
            ->filter(fn ($caso): bool => $caso->visivelPara($usuario))->values();

        return view('contatos.show', [
            // Conflito de interesse: só alerta, e só com o que o usuário pode ver (núcleo D-17a, D-66).
            'conflito' => app(ConflitosDeInteresse::class)->alertaPara($contato, $usuario),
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

        $contato->load(['telefones', 'emails', 'enderecos', 'indicadoPor', 'pessoaJuridica', 'empresas', 'responsavelEspolio']);

        return view('contatos.form', $this->dadosDoFormulario($contato));
    }

    public function update(ContatoRequest $request, Contato $contato): RedirectResponse
    {
        $this->cadastro->atualizar($contato, $request->dadosDoContato());
        Etiqueta::sincronizar($contato, $request);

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

    private function lista(Request $request, bool $apenasClientes): View|Response|StreamedResponse|BinaryFileResponse
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', 'in:pf,pj'],
            'perfil' => ['nullable', 'in:contato,cliente'],
            'situacao' => ['nullable', 'in:ativos,inativos,todos'],
            'ordem' => ['nullable', 'in:nome,tipo,documento,origem,cadastro'],
            'direcao' => ['nullable', 'in:asc,desc'],
            'letra' => ['nullable', 'regex:/^([a-z]|#)$/'],
            'por_pagina' => ['nullable', 'in:10,25,50,100,todos'],
            'colunas' => ['nullable', 'array'],
            'colunas.*' => ['in:tipo,documento,email,telefone,perfil,situacao'],
            'formato' => ['nullable', 'in:'.implode(',', Exportacao::FORMATOS)],
        ]);

        $consulta = $this->filtrarPorTermo(Contato::query(), (string) ($filtros['q'] ?? ''))
            ->with(['telefones', 'emails'])
            ->when($filtros['tipo'] ?? null, fn (Builder $consulta, string $tipo) => $consulta->where('tipo_pessoa', $tipo))
            // Índice alfabético (como no Astrea): pela primeira letra do nome, sem acento; "#" é número ou símbolo.
            ->when($filtros['letra'] ?? null, fn (Builder $consulta, string $letra) => $letra === '#'
                ? $consulta->whereRaw("substr(nome_busca, 1, 1) not between 'a' and 'z'")
                : $consulta->where('nome_busca', 'like', $letra.'%'))
            ->when($apenasClientes, fn (Builder $consulta) => $consulta->where('perfil', PerfilContato::Cliente))
            ->when(! $apenasClientes && ($filtros['perfil'] ?? null), fn (Builder $consulta) => $consulta->where('perfil', $filtros['perfil']))
            ->when(($filtros['situacao'] ?? 'ativos') !== 'todos', fn (Builder $consulta) => $consulta->where('ativo', ($filtros['situacao'] ?? 'ativos') === 'ativos'));

        $consulta = OrdenarLista::aplicar($consulta, $request, [
            'nome' => 'contatos.nome',
            'tipo' => 'contatos.tipo_pessoa',
            'documento' => 'contatos.cpf_cnpj',
            'origem' => 'contatos.origem',
            'cadastro' => 'contatos.created_at',
        ], 'nome');

        // Colunas exibidas: escolhidas pelo usuário na própria lista (o padrão mostra documento, e-mail, telefone e perfil).
        $colunas = $filtros['colunas'] ?? ['documento', 'email', 'telefone', 'perfil'];

        // Exportação com os filtros e a ordem atuais, sem paginação. Fica na auditoria.
        if (Exportacao::formato($request) !== null) {
            app(Auditoria::class)->registrar(acao: AcaoAuditoria::Exportar, entidade: 'contatos', dadosDepois: ['filtros' => $filtros]);

            return $this->exportar(Exportacao::formato($request), $consulta->get(), $colunas, $apenasClientes);
        }

        return view('contatos.index', [
            'contatos' => $this->paginar($consulta, (string) ($filtros['por_pagina'] ?? '25')),
            'filtros' => $filtros,
            'apenasClientes' => $apenasClientes,
            'colunas' => $colunas,
        ]);
    }

    /**
     * Rótulo e valor de cada coluna da lista (tela, CSV e impressão usam os mesmos).
     *
     * @return array<string, array{0: string, 1: callable(Contato): ?string}>
     */
    public static function colunasDaLista(): array
    {
        return [
            'tipo' => ['Tipo', fn (Contato $contato): string => $contato->tipo_pessoa->rotulo()],
            'documento' => ['CPF/CNPJ', fn (Contato $contato): ?string => $contato->cpfCnpjFormatado()],
            'email' => ['E-mail', fn (Contato $contato): ?string => $contato->emailPrincipal()],
            'telefone' => ['Telefone', fn (Contato $contato): ?string => $contato->telefonePrincipal()?->numeroFormatado()],
            'perfil' => ['Perfil', fn (Contato $contato): string => $contato->perfil->rotulo()],
            'situacao' => ['Situação', fn (Contato $contato): string => $contato->ativo ? 'Ativo' : 'Inativo'],
        ];
    }

    /**
     * @param  Collection<int, Contato>  $contatos
     * @param  list<string>  $colunas
     */
    private function exportar(string $formato, Collection $contatos, array $colunas, bool $apenasClientes): Response|StreamedResponse|BinaryFileResponse
    {
        $definicoes = self::colunasDaLista();
        $cabecalho = ['Nome', ...array_map(fn (string $coluna): string => $definicoes[$coluna][0], $colunas)];
        $linhas = $contatos->map(fn (Contato $contato): array => [$contato->nome, ...array_map(fn (string $coluna): ?string => $definicoes[$coluna][1]($contato), $colunas)])->all();

        return Exportacao::responder($formato, 'contatos-'.now()->format('Y-m-d-His'), $apenasClientes ? 'Clientes' : 'Contatos', $cabecalho, $linhas);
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

        $digitos = NormalizadorBusca::digitosDoNumero($termo);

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
    /**
     * Pagina a lista pela quantidade escolhida. "todos" mostra a lista inteira em uma página.
     */
    private function paginar(Builder $consulta, string $porPagina): LengthAwarePaginator
    {
        $quantidade = $porPagina === 'todos' ? max(1, (clone $consulta)->count()) : (int) $porPagina;

        return $consulta->paginate($quantidade)->withQueryString();
    }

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
            'tiposTelefone' => TipoTelefone::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
            'tiposEmail' => TipoEmail::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
            'tiposEndereco' => TipoEndereco::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\AcaoAuditoria;
use App\Enums\Perfil;
use App\Models\User;
use App\Services\Auditoria;
use App\Services\FichaDoUsuario;
use App\Services\RemocaoUsuario;
use App\Support\Exportacao;
use App\Support\OrdenarLista;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as RegraSenha;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Configurações › Usuários (E1). O administrador cria, edita, ativa e
 * desativa. Na criação, o administrador define a senha (regra D29) ou deixa
 * em branco para o usuário receber o link por e-mail. Na primeira entrada, o
 * usuário cadastra o 2FA (D33, D34) e depois troca a senha em Segurança da conta. As pastas que ele vê em Arquivos ficam
 * em "Pastas em Arquivos" (D60).
 */
class UsuarioController extends Controller
{
    /**
     * Lista em ordem alfabética, com busca por nome, e-mail ou OAB, função, situação e 2FA.
     */
    public function index(Request $request): View|Response|StreamedResponse|BinaryFileResponse
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'perfil' => ['nullable', Rule::enum(Perfil::class)],
            'dois_fatores' => ['nullable', 'in:ativo,pendente,dispensado'],
            'situacao' => ['nullable', 'in:ativo,inativo'],
            'formato' => ['nullable', 'in:'.implode(',', Exportacao::FORMATOS)],
        ]);

        $termo = trim((string) ($filtros['q'] ?? ''));
        $like = '%'.addcslashes($termo, '%_\\').'%';

        $consulta = User::query()
            ->when(mb_strlen($termo) >= 2, fn ($consulta) => $consulta->where(fn ($busca) => $busca
                ->pesquisar($termo)
                ->orWhere('email', 'like', $like)
                ->orWhere('oab_numero', 'like', $like)))
            ->when(filled($filtros['perfil'] ?? null), fn ($consulta) => $consulta->where('perfil', $filtros['perfil']))
            ->when(($filtros['situacao'] ?? null) === 'ativo', fn ($consulta) => $consulta->where('ativo', true))
            ->when(($filtros['situacao'] ?? null) === 'inativo', fn ($consulta) => $consulta->where('ativo', false))
            ->when(($filtros['dois_fatores'] ?? null) === 'dispensado', fn ($consulta) => $consulta->where('dois_fatores_dispensado', true))
            ->when(($filtros['dois_fatores'] ?? null) === 'ativo', fn ($consulta) => $consulta->where('dois_fatores_dispensado', false)->whereNotNull('dois_fatores_confirmado_em'))
            ->when(($filtros['dois_fatores'] ?? null) === 'pendente', fn ($consulta) => $consulta->where('dois_fatores_dispensado', false)->whereNull('dois_fatores_confirmado_em'));

        $consulta = OrdenarLista::aplicar($consulta, $request, [
            'nome' => 'users.name',
            'email' => 'users.email',
            'perfil' => 'users.perfil',
            'dois_fatores' => 'users.dois_fatores_confirmado_em',
        ], 'nome');

        if (($formato = Exportacao::formato($request)) !== null) {
            $linhas = $consulta->get()->map(fn (User $usuario): array => [
                $usuario->name,
                $usuario->email,
                $usuario->dois_fatores_dispensado ? 'Dispensado' : ($usuario->dois_fatores_confirmado_em ? 'Ativo' : 'Pendente'),
                $usuario->perfil?->rotulo(),
                $usuario->ativo ? 'Ativo' : 'Inativo',
            ])->all();

            return Exportacao::responder($formato, 'usuarios-'.now()->format('Y-m-d-His'), 'Usuários', ['Nome', 'E-mail', '2FA', 'Função', 'Situação'], $linhas);
        }

        $usuarios = $consulta->paginate(50)->withQueryString();

        return view('usuarios.index', [
            'usuarios' => $usuarios,
            'filtros' => $filtros,
        ]);
    }

    public function create(): View
    {
        return view('usuarios.form', ['usuario' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $this->validar($request);
        $senha = $request->validate(
            ['password' => ['nullable', 'confirmed', RegraSenha::defaults()]],
            ['password.confirmed' => 'A confirmação não confere com a senha.'],
        )['password'] ?? null;

        $emailComunicacao = $this->emailDeComunicacao($dados);

        $usuario = DB::transaction(function () use ($dados, $senha, $emailComunicacao): User {
            $usuario = User::create([...$dados, 'password' => $senha ?? Str::password(40), 'ativo' => true]);
            $usuario->definirEmailDeComunicacao($emailComunicacao);

            return $usuario;
        });
        app(FichaDoUsuario::class)->garantir($usuario);

        if ($senha !== null) {
            return redirect()->route('usuarios.index')->with('status', "{$usuario->name} cadastrado com a senha definida. Na primeira entrada, cadastra o autenticador (2FA).");
        }

        Password::broker()->sendResetLink(['email' => $usuario->email]);

        return redirect()->route('usuarios.index')->with('status', "{$usuario->name} cadastrado. O link para criar a senha foi enviado para {$usuario->email}.");
    }

    public function edit(User $usuario): View
    {
        return view('usuarios.form', ['usuario' => $usuario, 'ficha' => app(FichaDoUsuario::class)->garantir($usuario)]);
    }

    public function update(Request $request, User $usuario): RedirectResponse
    {
        $dados = $this->validar($request, $usuario);

        if ($usuario->is($request->user()) && ($dados['perfil'] !== Perfil::Administrador->value || ! $request->boolean('ativo'))) {
            return back()->withErrors(['perfil' => 'Você não pode tirar o seu próprio acesso de administrador.']);
        }

        $senha = $request->validate(
            ['password' => ['nullable', 'confirmed', RegraSenha::defaults()]],
            ['password.confirmed' => 'A confirmação não confere com a senha.'],
        )['password'] ?? null;

        $emailComunicacao = $this->emailDeComunicacao($dados);

        try {
            DB::transaction(function () use ($usuario, $dados, $request, $senha, $emailComunicacao): void {
                $usuario->update([
                    ...$dados,
                    'ativo' => $request->boolean('ativo'),
                    ...($senha !== null ? ['password' => $senha] : []),
                ]);
                $usuario->definirEmailDeComunicacao($emailComunicacao);
            });
        } catch (\LogicException $erro) {
            return back()->withInput()->withErrors(['email_comunicacao' => $erro->getMessage()]);
        }

        if ($senha !== null) {
            app(Auditoria::class)->registrar(
                acao: AcaoAuditoria::Editar,
                entidade: 'users',
                entidadeId: $usuario->id,
                entidadeCodigoPublico: $usuario->codigo_publico,
                dadosDepois: ['senha' => 'definida pelo administrador'],
            );
        }

        return redirect()->route('usuarios.index')->with('status', "{$usuario->name} atualizado.".($senha !== null ? ' Senha definida.' : ''));
    }

    /**
     * Remove o usuário. O que estiver ligado à conta dele vai para o advogado principal.
     */
    public function destroy(Request $request, User $usuario): RedirectResponse
    {
        $dados = $request->validate(['motivo' => ['required', 'string', 'max:255']], ['motivo.required' => 'Informe o motivo da remoção.']);

        try {
            $resultado = app(RemocaoUsuario::class)->remover($usuario, $request->user(), $dados['motivo']);
        } catch (\LogicException $erro) {
            return back()->withErrors(['usuario' => $erro->getMessage()]);
        }

        $mensagem = "{$usuario->name} removido.";
        if ($resultado['transferidos'] > 0) {
            $mensagem .= " {$resultado['transferidos']} vínculo(s) transferido(s) para o advogado principal.";
        }

        return redirect()->route('usuarios.index')->with('status', $mensagem);
    }

    /**
     * Tira o e-mail de comunicações dos dados do usuário (não é coluna de users).
     *
     * @param  array<string, mixed>  $dados
     */
    private function emailDeComunicacao(array &$dados): ?string
    {
        $email = $dados['email_comunicacao'] ?? null;
        unset($dados['email_comunicacao']);

        return $email;
    }

    /**
     * @return array<string, mixed>
     */
    private function validar(Request $request, ?User $usuario = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($usuario?->id)],
            'email_comunicacao' => ['nullable', 'email', 'max:255'],
            'perfil' => ['required', Rule::enum(Perfil::class)],
            'oab_numero' => ['nullable', 'string', 'max:20'],
            'oab_uf' => ['nullable', 'string', 'size:2'],
        ]);
    }
}

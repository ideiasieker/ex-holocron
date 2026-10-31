<?php

namespace App\Http\Controllers;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Configurações › Usuários (E1). O administrador cria, edita, ativa e
 * desativa. O novo usuário recebe o link para criar a senha e, na primeira
 * entrada, cadastra o 2FA (D33, D34). As pastas que ele vê em Arquivos ficam
 * em "Pastas em Arquivos" (D60).
 */
class UsuarioController extends Controller
{
    public function index(): View
    {
        return view('usuarios.index', [
            'usuarios' => User::query()->orderByDesc('ativo')->orderBy('name')->paginate(50),
        ]);
    }

    public function create(): View
    {
        return view('usuarios.form', ['usuario' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $this->validar($request);

        $usuario = User::create([...$dados, 'password' => Str::password(40), 'ativo' => true]);
        Password::broker()->sendResetLink(['email' => $usuario->email]);

        return redirect()->route('usuarios.index')->with('status', "{$usuario->name} cadastrado. O link para criar a senha foi enviado para {$usuario->email}.");
    }

    public function edit(User $usuario): View
    {
        return view('usuarios.form', ['usuario' => $usuario]);
    }

    public function update(Request $request, User $usuario): RedirectResponse
    {
        $dados = $this->validar($request, $usuario);

        if ($usuario->is($request->user()) && ($dados['perfil'] !== Perfil::Administrador->value || ! $request->boolean('ativo'))) {
            return back()->withErrors(['perfil' => 'Você não pode tirar o seu próprio acesso de administrador.']);
        }

        $usuario->update([...$dados, 'ativo' => $request->boolean('ativo')]);

        return redirect()->route('usuarios.index')->with('status', "{$usuario->name} atualizado.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validar(Request $request, ?User $usuario = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($usuario?->id)],
            'perfil' => ['required', Rule::enum(Perfil::class)],
            'oab_numero' => ['nullable', 'string', 'max:20'],
            'oab_uf' => ['nullable', 'string', 'size:2'],
        ]);
    }
}

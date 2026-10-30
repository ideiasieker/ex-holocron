<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AcaoAuditoria;
use App\Http\Controllers\Controller;
use App\Services\Auditoria;
use App\Services\DoisFatores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AlterarSenhaController extends Controller
{
    public function edit(): View
    {
        return view('auth.alterar-senha');
    }

    /**
     * Troca de senha pelo próprio usuário: exige a senha atual e o código do
     * autenticador.
     */
    public function update(Request $request, DoisFatores $doisFatores, Auditoria $auditoria): RedirectResponse
    {
        $request->validate([
            'senha_atual' => ['required', 'current_password'],
            'codigo' => ['required', 'string'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $usuario = $request->user();

        if (! $doisFatores->verificar($usuario, $request->string('codigo')->toString())) {
            throw ValidationException::withMessages([
                'codigo' => 'Código inválido. Confira o código no aplicativo autenticador e tente de novo.',
            ]);
        }

        $usuario->forceFill(['password' => $request->string('password')->toString()])->save();

        $auditoria->registrar(
            acao: AcaoAuditoria::Editar,
            entidade: 'users',
            entidadeId: $usuario->id,
            entidadeCodigoPublico: $usuario->codigo_publico,
            dadosDepois: ['senha' => 'alterada'],
        );

        return redirect()->route('senha.edit')->with('status', 'Senha alterada.');
    }
}

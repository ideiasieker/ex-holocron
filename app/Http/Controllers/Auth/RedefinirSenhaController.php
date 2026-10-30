<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\DoisFatores;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RedefinirSenhaController extends Controller
{
    public function create(Request $request, string $token): View
    {
        return view('auth.redefinir-senha', [
            'token' => $token,
            'email' => $request->string('email'),
        ]);
    }

    /**
     * Quem já tem 2FA precisa informar o código do autenticador (ou um código
     * de recuperação) para trocar a senha pelo link do e-mail.
     */
    public function store(Request $request, DoisFatores $doisFatores): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'string', 'email'],
            'codigo' => ['nullable', 'string'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $situacao = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $usuario, string $senha) use ($request, $doisFatores): void {
                if ($usuario->temDoisFatoresAtivo() && ! $doisFatores->verificar($usuario, $request->string('codigo')->toString())) {
                    throw ValidationException::withMessages([
                        'codigo' => 'Informe o código atual do aplicativo autenticador ou um código de recuperação.',
                    ]);
                }

                $usuario->forceFill([
                    'password' => $senha,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($usuario));
            },
        );

        if ($situacao !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => __($situacao)]);
        }

        return redirect()->route('login')->with('status', __($situacao));
    }
}

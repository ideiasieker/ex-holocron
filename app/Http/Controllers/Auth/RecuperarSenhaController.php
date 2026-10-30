<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class RecuperarSenhaController extends Controller
{
    public function create(): View
    {
        return view('auth.esqueci-senha');
    }

    /**
     * Envia o link de redefinição. A resposta é a mesma exista ou não o
     * e-mail, para não revelar quem tem conta.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $situacao = Password::sendResetLink($request->only('email'));

        if ($situacao === Password::RESET_THROTTLED) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => __($situacao)]);
        }

        return back()->with('status', __(Password::RESET_LINK_SENT));
    }
}

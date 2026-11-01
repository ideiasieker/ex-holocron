<?php

namespace App\Http\Controllers;

use App\Models\UsuarioEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * E-mails do próprio usuário além do de acesso. Marca quais recebem cópia das notificações.
 */
class PerfilEmailsController extends Controller
{
    public function index(Request $request): View
    {
        return view('perfil.emails', [
            'emails' => $request->user()->emailsAdicionais()->orderBy('email')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('usuario_emails', 'email')->where('usuario_id', $request->user()->id)->whereNull('deleted_at')],
            'receber_copia' => ['nullable', 'boolean'],
        ]);

        $request->user()->emailsAdicionais()->create([
            'email' => mb_strtolower($dados['email']),
            'tipo' => 'pessoal',
            'receber_copia' => (bool) ($dados['receber_copia'] ?? false),
        ]);

        return back()->with('status', 'E-mail cadastrado.');
    }

    public function alternarCopia(Request $request, UsuarioEmail $email): RedirectResponse
    {
        abort_unless($email->usuario_id === $request->user()->id, 404);

        $email->update(['receber_copia' => ! $email->receber_copia]);

        return back()->with('status', $email->receber_copia ? 'Cópia das notificações ativada.' : 'Cópia das notificações desativada.');
    }

    public function excluir(Request $request, UsuarioEmail $email): RedirectResponse
    {
        abort_unless($email->usuario_id === $request->user()->id, 404);

        $motivo = $request->validate(['motivo' => ['required', 'string', 'max:500']], ['motivo.required' => 'Informe o motivo da exclusão.'])['motivo'];
        $email->excluir($motivo);

        return back()->with('status', 'E-mail removido.');
    }
}

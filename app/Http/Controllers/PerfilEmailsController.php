<?php

namespace App\Http\Controllers;

use App\Models\UsuarioEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    /**
     * Marca um e-mail pessoal como principal de comunicações. Só pode existir um por usuário.
     */
    public function definirComunicacao(Request $request, UsuarioEmail $email): RedirectResponse
    {
        abort_unless($email->usuario_id === $request->user()->id, 404);

        DB::transaction(function () use ($request, $email): void {
            UsuarioEmail::query()
                ->where('usuario_id', $request->user()->id)
                ->where('tipo', UsuarioEmail::TIPO_COMUNICACAO)
                ->whereKeyNot($email->id)
                ->get()
                ->each(fn (UsuarioEmail $anterior) => $anterior->update(['tipo' => UsuarioEmail::TIPO_PESSOAL]));

            $email->update(['tipo' => UsuarioEmail::TIPO_COMUNICACAO]);
        });

        return back()->with('status', 'Principal de comunicações atualizado. Resumos e mensagens vão para '.$email->email.'.');
    }

    /**
     * Volta a usar o e-mail de acesso como principal de comunicações.
     */
    public function limparComunicacao(Request $request): RedirectResponse
    {
        UsuarioEmail::query()
            ->where('usuario_id', $request->user()->id)
            ->where('tipo', UsuarioEmail::TIPO_COMUNICACAO)
            ->get()
            ->each(fn (UsuarioEmail $email) => $email->update(['tipo' => UsuarioEmail::TIPO_PESSOAL]));

        return back()->with('status', 'Resumos e mensagens voltam para o e-mail de acesso.');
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

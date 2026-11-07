<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\CofreTotpConta;
use App\Models\User;
use App\Services\CofreTotp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Configurações › Authenticator (D63): contas TOTP, chaves e compartilhamento. Só o administrador.
 */
class AuthenticatorController extends Controller
{
    public function index(): View
    {
        return view('configuracoes.authenticator', [
            'contas' => CofreTotpConta::query()->with(['criador:id,name', 'usuarios:id,name,codigo_publico'])->orderBy('titulo')->get(),
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, CofreTotp $cofre): RedirectResponse
    {
        $dados = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'uri' => ['nullable', 'string', 'max:2000'],
            'emissor' => ['nullable', 'string', 'max:150'],
            'conta' => ['nullable', 'string', 'max:190'],
            'segredo' => ['nullable', 'string', 'max:500'],
            'digitos' => ['nullable', 'integer'],
            'periodo' => ['nullable', 'integer'],
            'algoritmo' => ['nullable', 'string'],
        ], [
            'titulo.required' => 'Informe um título para a conta.',
        ]);

        if (blank($dados['uri'] ?? null) && blank($dados['segredo'] ?? null)) {
            return back()->withInput()->withErrors(['segredo' => 'Informe a URI otpauth:// ou o segredo.']);
        }

        $conta = $cofre->cadastrar($dados, $request->user());

        return back()->with('status', "Conta {$conta->titulo} cadastrada.");
    }

    public function atualizar(Request $request, CofreTotpConta $conta, CofreTotp $cofre): RedirectResponse
    {
        $dados = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'uri' => ['nullable', 'string', 'max:2000'],
            'emissor' => ['nullable', 'string', 'max:150'],
            'conta' => ['nullable', 'string', 'max:190'],
            'segredo' => ['nullable', 'string', 'max:500'],
            'digitos' => ['nullable', 'integer'],
            'periodo' => ['nullable', 'integer'],
            'algoritmo' => ['nullable', 'string'],
        ], [
            'titulo.required' => 'Informe um título para a conta.',
        ]);

        $cofre->atualizar($conta, $dados);

        return back()->with('status', "Conta {$conta->titulo} atualizada.");
    }

    public function excluir(Request $request, CofreTotpConta $conta): RedirectResponse
    {
        $motivo = $request->validate(['motivo' => ['required', 'string', 'max:500']], ['motivo.required' => 'Informe o motivo.'])['motivo'];
        $conta->excluir($motivo);

        return back()->with('status', 'Conta removida.');
    }

    public function compartilhar(Request $request, CofreTotpConta $conta, CofreTotp $cofre): RedirectResponse
    {
        $dados = $request->validate([
            'usuario_id' => ['required', Rule::exists('users', 'id')->where('ativo', true)],
        ], ['usuario_id.required' => 'Escolha um usuário.']);

        $cofre->compartilhar($conta, User::query()->findOrFail($dados['usuario_id']), $request->user());

        return back()->with('status', 'Acesso compartilhado.');
    }

    public function removerCompartilhamento(CofreTotpConta $conta, User $usuario, CofreTotp $cofre): RedirectResponse
    {
        $cofre->removerCompartilhamento($conta, $usuario);

        return back()->with('status', 'Acesso removido.');
    }
}

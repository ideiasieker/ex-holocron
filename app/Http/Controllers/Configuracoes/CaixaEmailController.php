<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\CaixaEmail;
use App\Models\EnderecoEmail;
use App\Models\User;
use App\Services\Email\ClienteImap;
use App\Services\Email\EnvioEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Caixas de e-mail reais (Hostinger) e os aliases que recebem nelas. Cada alias pertence a um usuário,
 * que vê os e-mails recebidos nele (D28). A senha é digitada aqui, gravada criptografada e nunca exibida.
 */
class CaixaEmailController extends Controller
{
    public function index(): View
    {
        return view('configuracoes.caixas-email', [
            'caixas' => CaixaEmail::query()->with(['enderecos.usuario:id,name'])->orderBy('nome')->get(),
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Confere IMAP e SMTP da caixa, sem enviar nem ler e-mails. Mostra o resultado de cada um.
     */
    public function testar(CaixaEmail $caixa, ClienteImap $imap, EnvioEmail $envio): RedirectResponse
    {
        $imapErro = $imap->testarConexao($caixa);
        $smtpErro = $envio->testarSmtp($caixa);

        if ($imapErro === null && $smtpErro === null) {
            return back()->with('status', "Caixa {$caixa->endereco}: IMAP e SMTP conectaram.");
        }

        return back()->withErrors(['teste' => implode(' · ', array_filter([$imapErro, $smtpErro]))]);
    }

    /**
     * Remove a caixa (exclusão lógica, com motivo). Os aliases dela deixam de receber.
     */
    public function excluirCaixa(Request $request, CaixaEmail $caixa): RedirectResponse
    {
        $motivo = $request->validate(['motivo' => ['required', 'string', 'max:500']], ['motivo.required' => 'Informe o motivo.'])['motivo'];
        $caixa->excluir($motivo);

        return back()->with('status', 'Caixa removida.');
    }

    /**
     * Remove o alias (exclusão lógica, com motivo).
     */
    public function excluirAlias(Request $request, EnderecoEmail $alias): RedirectResponse
    {
        $motivo = $request->validate(['motivo' => ['required', 'string', 'max:500']], ['motivo.required' => 'Informe o motivo.'])['motivo'];
        $alias->excluir($motivo);

        return back()->with('status', 'Alias removido.');
    }

    public function storeCaixa(Request $request): RedirectResponse
    {
        $dados = $this->validarCaixa($request, null);

        CaixaEmail::query()->create($dados);

        return back()->with('status', 'Caixa cadastrada.');
    }

    public function updateCaixa(Request $request, CaixaEmail $caixa): RedirectResponse
    {
        $dados = $this->validarCaixa($request, $caixa);

        // Senha em branco na edição significa "manter a atual".
        if (blank($dados['senha'] ?? null)) {
            unset($dados['senha']);
        }

        $caixa->update($dados);

        return back()->with('status', 'Caixa atualizada.');
    }

    public function storeAlias(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'caixa_id' => ['required', 'integer', Rule::exists('caixas_email', 'id')->whereNull('deleted_at')],
            'endereco' => ['required', 'email', 'max:255', Rule::unique('enderecos_email', 'endereco')->whereNull('deleted_at')],
            'nome_exibicao' => ['nullable', 'string', 'max:255'],
            'usuario_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('ativo', true)],
            'principal' => ['nullable', 'boolean'],
        ]);

        EnderecoEmail::query()->create([...$dados, 'endereco' => mb_strtolower($dados['endereco']), 'principal' => (bool) ($dados['principal'] ?? false)]);

        return back()->with('status', 'Alias cadastrado.');
    }

    public function updateAlias(Request $request, EnderecoEmail $alias): RedirectResponse
    {
        // O endereço do alias não muda: troca-se de alias cadastrando outro. Muda o dono e o nome de exibição.
        $dados = $request->validate([
            'nome_exibicao' => ['nullable', 'string', 'max:255'],
            'usuario_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('ativo', true)],
            'principal' => ['nullable', 'boolean'],
        ]);

        $alias->update([...$dados, 'principal' => (bool) ($dados['principal'] ?? false)]);

        return back()->with('status', 'Alias atualizado.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validarCaixa(Request $request, ?CaixaEmail $caixa): array
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'endereco' => ['required', 'email', 'max:255', Rule::unique('caixas_email', 'endereco')->ignore($caixa)->whereNull('deleted_at')],
            'imap_servidor' => ['required', 'string', 'max:255'],
            'imap_porta' => ['required', 'integer', 'between:1,65535'],
            'smtp_servidor' => ['nullable', 'string', 'max:255'],
            'smtp_porta' => ['nullable', 'integer', 'between:1,65535'],
            'seguranca' => ['required', 'in:ssl,tls,none'],
            'login' => ['required', 'string', 'max:255'],
            'senha' => [$caixa ? 'nullable' : 'required', 'string', 'max:255'],
            'ativo' => ['nullable', 'boolean'],
        ]);

        $dados['endereco'] = mb_strtolower($dados['endereco']);
        $dados['ativo'] = (bool) ($dados['ativo'] ?? false);

        return $dados;
    }
}

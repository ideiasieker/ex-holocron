<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Mail\CopiaNotificacao;
use App\Models\ConfiguracaoEmail;
use App\Services\Email\EmailTransacional;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

/**
 * E-mail transacional: os campos correspondem às variáveis MAIL_* do ambiente. Só administradores.
 */
class ConfiguracaoEmailController extends Controller
{
    public function index(): View
    {
        return view('configuracoes.email-transacional', ['config' => ConfiguracaoEmail::atual()]);
    }

    public function salvar(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'servidor' => ['required', 'string', 'max:255'],
            'porta' => ['required', 'integer', 'between:1,65535'],
            'criptografia' => ['required', 'in:ssl,tls,none'],
            'usuario' => ['required', 'string', 'max:255'],
            'senha' => ['nullable', 'string', 'max:255'],
            'remetente_endereco' => ['required', 'email', 'max:255'],
            'remetente_nome' => ['nullable', 'string', 'max:255'],
            'ativo' => ['nullable', 'boolean'],
        ]);

        $config = ConfiguracaoEmail::atual() ?? new ConfiguracaoEmail;

        // Senha em branco mantém a atual.
        if (blank($dados['senha'] ?? null)) {
            unset($dados['senha']);
        }

        $config->fill([...$dados, 'ativo' => (bool) ($dados['ativo'] ?? false)])->save();

        return back()->with('status', 'Configuração de e-mail salva.');
    }

    public function testar(Request $request, EmailTransacional $transacional): RedirectResponse
    {
        if (! $transacional->configurado()) {
            return back()->withErrors(['teste' => 'Salve a configuração e marque "Ativo" antes de testar.']);
        }

        [$endereco, $nome] = $transacional->remetente();

        try {
            Mail::mailer($transacional->preparar())->to($request->user()->email)->send(new CopiaNotificacao('Teste de envio', 'Se você recebeu esta mensagem, o e-mail transacional está funcionando.', null, $endereco, $nome));
        } catch (Throwable $erro) {
            return back()->withErrors(['teste' => 'Não consegui enviar: '.mb_substr($erro->getMessage(), 0, 200)]);
        }

        return back()->with('status', 'Teste enviado para '.$request->user()->email.'.');
    }
}

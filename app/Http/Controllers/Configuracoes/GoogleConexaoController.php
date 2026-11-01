<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\ConexaoGoogle;
use App\Services\BackupBanco;
use App\Services\GoogleWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Conecta a conta Google do escritório (Drive e Meet). Só administradores.
 */
class GoogleConexaoController extends Controller
{
    private const SESSAO_ESTADO = 'google_estado';

    public function conectar(Request $request, GoogleWorkspace $google): RedirectResponse
    {
        if (! $google->configurado()) {
            return back()->withErrors(['google' => 'Configure GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET e GOOGLE_REDIRECT_URI no ambiente antes de conectar.']);
        }

        $estado = Str::random(40);
        $request->session()->put(self::SESSAO_ESTADO, $estado);

        return redirect()->away($google->urlDeAutorizacao($estado));
    }

    public function retorno(Request $request, GoogleWorkspace $google): RedirectResponse
    {
        $esperado = (string) $request->session()->pull(self::SESSAO_ESTADO, '');

        if ($request->query('error') !== null || $esperado === '' || ! hash_equals($esperado, (string) $request->query('state'))) {
            return redirect()->route('configuracoes.integracoes.index')->withErrors(['google' => 'A autorização do Google foi cancelada ou não confere. Tente de novo.']);
        }

        try {
            $conexao = $google->conectar((string) $request->query('code'), $request->user()->id);
        } catch (RuntimeException $erro) {
            return redirect()->route('configuracoes.integracoes.index')->withErrors(['google' => $erro->getMessage()]);
        }

        return redirect()->route('configuracoes.integracoes.index')->with('status', 'Conta Google conectada: '.$conexao->conta_email.'.');
    }

    public function testar(GoogleWorkspace $google): RedirectResponse
    {
        try {
            $pasta = $google->pastaDeBackup();
        } catch (RuntimeException $erro) {
            return back()->withErrors(['google' => $erro->getMessage()]);
        }

        return back()->with('status', 'Conexão com o Drive funcionando. Pasta de backups: '.$pasta.'.');
    }

    public function backupAgora(BackupBanco $backup): RedirectResponse
    {
        try {
            $nome = $backup->executar();
        } catch (RuntimeException $erro) {
            return back()->withErrors(['google' => 'Backup não concluído: '.$erro->getMessage()]);
        }

        return back()->with('status', 'Backup enviado ao Drive: '.$nome.'.');
    }

    public function desconectar(): RedirectResponse
    {
        ConexaoGoogle::atual()?->excluir('Desconectada pelo administrador');

        return back()->with('status', 'Conta Google desconectada.');
    }
}

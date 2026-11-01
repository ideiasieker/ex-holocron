<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Services\CorrecoesAstrea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Correções do Astrea: envia o plano (JSON), mostra a prévia e aplica só o que for confirmado.
 * Só administradores. Nada é gravado antes da confirmação.
 */
class CorrecoesAstreaController extends Controller
{
    private const SESSAO = 'correcoes_astrea.plano';

    public function __construct(private CorrecoesAstrea $correcoes) {}

    public function index(): View
    {
        $plano = session(self::SESSAO);

        return view('configuracoes.correcoes-astrea', [
            'analise' => $plano ? $this->correcoes->analisar($plano) : null,
        ]);
    }

    public function analisar(Request $request): RedirectResponse
    {
        $request->validate(['arquivo' => ['required', 'file', 'mimes:json,txt', 'max:20480']]);

        // O Windows PowerShell grava o arquivo com marca BOM no início; ela é removida antes de ler o JSON.
        $conteudo = ltrim((string) file_get_contents($request->file('arquivo')->getRealPath()), "\xEF\xBB\xBF");
        $plano = json_decode($conteudo, true);

        if (! is_array($plano) || ! array_is_list($plano)) {
            return back()->withErrors(['arquivo' => 'O arquivo não tem a lista de correções esperada.']);
        }

        session([self::SESSAO => $plano]);

        return redirect()->route('configuracoes.correcoes-astrea.index');
    }

    public function aplicar(Request $request): RedirectResponse
    {
        $plano = session(self::SESSAO);

        if (! $plano) {
            return redirect()->route('configuracoes.correcoes-astrea.index')->withErrors(['arquivo' => 'Envie o plano antes de aplicar.']);
        }

        $aprovados = $request->validate(['aprovados' => ['nullable', 'array'], 'aprovados.*' => ['string', 'max:200']])['aprovados'] ?? [];
        $resultado = $this->correcoes->aplicar($plano, $aprovados);

        session()->forget(self::SESSAO);

        return redirect()->route('configuracoes.correcoes-astrea.index')
            ->with('status', "Correções aplicadas: {$resultado['aplicados']}. Ignoradas: ".count($resultado['ignorados']).'.')
            ->with('ignorados', $resultado['ignorados']);
    }
}

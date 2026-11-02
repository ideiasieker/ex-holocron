<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\EscritorioDados;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Configurações › Escritório: dados do escritório usados como campos nos modelos de documento.
 */
class EscritorioConfiguracaoController extends Controller
{
    public function index(): View
    {
        return view('configuracoes.escritorio', ['dados' => EscritorioDados::atual()]);
    }

    public function salvar(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['nullable', 'string', 'max:255'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'telefone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'oab' => ['nullable', 'string', 'max:40'],
            'advogado_responsavel' => ['nullable', 'string', 'max:255'],
            'banco' => ['nullable', 'string', 'max:255'],
            'pix' => ['nullable', 'string', 'max:255'],
        ]);

        EscritorioDados::atual()->fill($dados)->save();

        return back()->with('status', 'Dados do escritório salvos.');
    }
}

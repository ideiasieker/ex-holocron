<?php

namespace App\Http\Controllers;

use App\Models\Contato;
use App\Models\ModeloDocumento;
use App\Services\GeracaoDocumento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use LogicException;

/**
 * Declarações avulsas do cliente (hipossuficiência e residência): geradas a partir da ficha do cliente.
 */
class DeclaracaoController extends Controller
{
    public function gerar(Request $request, Contato $contato, ModeloDocumento $modelo, GeracaoDocumento $geracao): RedirectResponse
    {
        Gate::authorize('documentos.criar');

        if (! in_array($modelo->tipo, ['hipossuficiencia', 'residencia'], true) || ! $modelo->ativo) {
            return back()->withErrors(['modelo' => 'Escolha um modelo ativo de declaração.']);
        }

        try {
            $documento = $geracao->gerarDeclaracao($contato, $modelo, $request->user());
        } catch (LogicException $erro) {
            return back()->withErrors(['modelo' => $erro->getMessage()]);
        }

        return back()->with('status', "Declaração \"{$documento->nome}\" gerada na pasta Documentos do cliente.");
    }
}

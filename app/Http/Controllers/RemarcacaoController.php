<?php

namespace App\Http\Controllers;

use App\Models\Audiencia;
use App\Models\Prazo;
use App\Models\SolicitacaoRemarcacao;
use App\Services\Remarcacoes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use LogicException;

/**
 * Decisão do pedido de remarcação, só por Administrador ou Advogado
 * Principal (núcleo D-85a). A decisão vai para a auditoria.
 */
class RemarcacaoController extends Controller
{
    public function __invoke(Request $request, SolicitacaoRemarcacao $solicitacao, Remarcacoes $remarcacoes): RedirectResponse
    {
        $dados = $request->validate([
            'decisao' => ['required', 'in:aprovar,recusar'],
            'observacao' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $remarcacoes->decidir($solicitacao, $dados['decisao'] === 'aprovar', $request->user(), $dados['observacao'] ?? null);
        } catch (LogicException $erro) {
            return back()->withErrors(['decisao' => $erro->getMessage()]);
        }

        $referencia = $solicitacao->referencia;
        $destino = match (true) {
            $referencia instanceof Prazo => route('prazos.show', $referencia),
            $referencia instanceof Audiencia => route('audiencias.show', $referencia->fresh()->audienciaSeguinte ?? $referencia),
            default => route('prazos-audiencias.index', ['aba' => 'remarcacoes']),
        };

        return redirect()->to($destino)->with('status', $dados['decisao'] === 'aprovar' ? 'Remarcação aprovada.' : 'Pedido de remarcação recusado.');
    }
}

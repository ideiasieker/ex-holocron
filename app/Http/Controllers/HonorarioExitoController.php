<?php

namespace App\Http\Controllers;

use App\Models\Processo;
use App\Services\HonorarioExito;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use LogicException;

/**
 * Honorário de êxito do processo: percentual, valor executado e data do mandado de pagamento.
 */
class HonorarioExitoController extends Controller
{
    public function __construct(private HonorarioExito $exito) {}

    public function edit(Processo $processo): View
    {
        Gate::authorize('financeiro.criar');

        return view('processos.exito', ['processo' => $processo]);
    }

    public function update(Request $request, Processo $processo): RedirectResponse
    {
        Gate::authorize('financeiro.criar');

        $dados = $request->validate([
            'percentual_exito' => ['required', 'numeric', 'min:0', 'max:100'],
            'valor_executado' => ['required', 'numeric', 'min:0'],
            'mandado_pagamento_em' => ['required', 'date'],
        ]);

        try {
            $lancamento = $this->exito->registrarMandado(
                $processo,
                (float) $dados['percentual_exito'],
                (float) $dados['valor_executado'],
                Carbon::parse($dados['mandado_pagamento_em']),
                $request->user(),
            );
        } catch (LogicException $erro) {
            return back()->withErrors(['percentual_exito' => $erro->getMessage()])->withInput();
        }

        return redirect()->route('processos.show', $processo)->with('status', $lancamento
            ? 'Mandado registrado. Honorário de êxito lançado no Financeiro.'
            : 'Dados do êxito atualizados.');
    }
}

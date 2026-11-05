<?php

namespace App\Http\Controllers;

use App\Models\Caixa;
use App\Models\RegraRetencao;
use App\Services\RegrasRetencao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Regras de retenção percentual sobre as receitas de todos os caixas.
 * Quem gere regras de rateio cria, altera e exclui as de retenção.
 */
class FinanceiroRetencaoController extends Controller
{
    public function index(): View
    {
        return view('financeiro.retencoes', [
            'regras' => RegraRetencao::query()->with('caixaDestino:id,nome')->orderBy('nome')->get(),
            'caixas' => Caixa::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
        ]);
    }

    public function store(Request $request, RegrasRetencao $retencoes): RedirectResponse
    {
        $retencoes->criar($this->validar($request), $request->user());

        return back()->with('status', 'Regra de retenção criada.');
    }

    public function update(Request $request, RegraRetencao $regra, RegrasRetencao $retencoes): RedirectResponse
    {
        $retencoes->atualizar($regra, [...$this->validar($request), 'ativo' => $request->boolean('ativo')], $request->user());

        return back()->with('status', "Regra \"{$regra->nome}\" atualizada. Lançamentos já feitos não mudam.");
    }

    public function excluir(Request $request, RegraRetencao $regra): RedirectResponse
    {
        Gate::authorize('gerir-regras-rateio');

        $motivo = $request->validate(['motivo' => ['required', 'string', 'max:500']], ['motivo.required' => 'Informe o motivo da exclusão.'])['motivo'];

        $regra->excluir($motivo);

        return back()->with('status', "Regra \"{$regra->nome}\" excluída.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validar(Request $request): array
    {
        Gate::authorize('gerir-regras-rateio');

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'percentual' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'caixa_destino_id' => ['required', 'integer', 'exists:caixas,id'],
            'vigencia_inicio' => ['required', 'date'],
            'vigencia_fim' => ['nullable', 'date'],
        ]);

        return [...$dados, 'excluir_salarios' => $request->boolean('excluir_salarios')];
    }
}

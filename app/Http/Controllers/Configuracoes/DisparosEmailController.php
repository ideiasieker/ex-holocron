<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\DisparoConfiguracao;
use App\Services\Disparos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Tela Configurações › Integrações › Disparos de e-mail: ligado, destinatários, antecedência e textos
 * de cada tipo de e-mail automático. Só administradores.
 */
class DisparosEmailController extends Controller
{
    public function index(Request $request): View
    {
        $this->exigirAdministrador($request);

        $itens = collect(Disparos::catalogo())->map(fn (array $definicao, string $tipo): array => [
            'tipo' => $tipo,
            'definicao' => $definicao,
            'config' => Disparos::configuracao($tipo),
        ])->values();

        return view('configuracoes.disparos-email', [
            'itens' => $itens,
            'variaveis' => Disparos::VARIAVEIS,
        ]);
    }

    public function salvar(Request $request, string $tipo): RedirectResponse
    {
        $this->exigirAdministrador($request);

        $definicao = Disparos::catalogo()[$tipo] ?? abort(404);

        $dados = $request->validate([
            'ativo' => ['nullable', 'boolean'],
            'destinatarios' => ['nullable', 'array'],
            'destinatarios.*' => ['string', Rule::in(['cliente', 'usuario', 'responsavel', 'administrador'])],
            'antecedencia_horas' => ['nullable', 'integer', 'min:1', 'max:168'],
            'assunto' => ['required', 'string', 'max:255'],
            'corpo' => ['nullable', 'string', 'max:5000'],
        ]);

        DisparoConfiguracao::query()->updateOrCreate(['tipo' => $tipo], [
            'ativo' => $request->boolean('ativo'),
            'destinatarios' => $definicao['editavel_destinatarios']
                ? array_values(array_intersect(array_unique($dados['destinatarios'] ?? []), ['responsavel', 'administrador']))
                : $definicao['destinatarios'],
            'antecedencia_horas' => $definicao['antecedencia_horas'] !== null
                ? (int) ($dados['antecedencia_horas'] ?? $definicao['antecedencia_horas'])
                : null,
            'assunto' => $dados['assunto'],
            'corpo' => $definicao['corpo'] !== '' ? (string) ($dados['corpo'] ?? '') : $definicao['corpo'],
        ]);

        return back()->with('status', 'Configuração de "'.$definicao['rotulo'].'" salva.');
    }

    private function exigirAdministrador(Request $request): void
    {
        abort_unless($request->user()?->eAdministrador(), 403, 'Só o administrador configura os disparos de e-mail.');
    }
}

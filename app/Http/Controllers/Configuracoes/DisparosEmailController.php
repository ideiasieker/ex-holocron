<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\DisparoConfiguracao;
use App\Models\DisparoModelo;
use App\Services\Disparos;
use App\Support\HtmlEmail;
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
            'modelos' => DisparoModelo::query()->orderBy('nome')->get(),
            'gatilhos' => DisparoModelo::GATILHOS,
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
            'corpo' => ['nullable', 'string', 'max:60000'],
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
            'corpo' => $definicao['corpo'] !== '' ? HtmlEmail::sanitizar((string) ($dados['corpo'] ?? '')) : $definicao['corpo'],
        ]);

        return back()->with('status', 'Configuração de "'.$definicao['rotulo'].'" salva.');
    }

    public function criarModelo(Request $request): RedirectResponse
    {
        $this->exigirAdministrador($request);

        DisparoModelo::query()->create($this->dadosDoModelo($request));

        return back()->with('status', 'Modelo criado.');
    }

    public function salvarModelo(Request $request, DisparoModelo $modelo): RedirectResponse
    {
        $this->exigirAdministrador($request);

        $modelo->update($this->dadosDoModelo($request));

        return back()->with('status', 'Modelo "'.$modelo->nome.'" salvo.');
    }

    public function excluirModelo(Request $request, DisparoModelo $modelo): RedirectResponse
    {
        $this->exigirAdministrador($request);

        $dados = $request->validate(['motivo' => ['required', 'string', 'max:255']]);

        $nome = $modelo->nome;
        $modelo->update(['ativo' => false]);
        $modelo->motivo_exclusao = $dados['motivo'];
        $modelo->delete();

        return back()->with('status', 'Modelo "'.$nome.'" excluído. Os envios já feitos continuam no histórico.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dadosDoModelo(Request $request): array
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'gatilho' => ['required', Rule::in(array_keys(DisparoModelo::GATILHOS))],
            'ativo' => ['nullable', 'boolean'],
            'antecedencia_horas' => ['required', 'integer', 'min:1', 'max:720'],
            'assunto' => ['required', 'string', 'max:255'],
            'corpo' => ['required', 'string', 'max:60000'],
        ]);

        return [
            'nome' => $dados['nome'],
            'gatilho' => $dados['gatilho'],
            'ativo' => $request->boolean('ativo'),
            'antecedencia_horas' => (int) $dados['antecedencia_horas'],
            'destinatarios' => ['cliente'],
            'assunto' => $dados['assunto'],
            'corpo' => HtmlEmail::sanitizar($dados['corpo']),
        ];
    }

    private function exigirAdministrador(Request $request): void
    {
        abort_unless($request->user()?->eAdministrador(), 403, 'Só o administrador configura os disparos de e-mail.');
    }
}

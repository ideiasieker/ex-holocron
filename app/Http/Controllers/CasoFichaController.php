<?php

namespace App\Http\Controllers;

use App\Enums\InstanciaProcesso;
use App\Enums\Polo;
use App\Enums\TipoProcesso;
use App\Exceptions\NumeroCnjInvalidoException;
use App\Models\Caso;
use App\Models\Contato;
use App\Models\Qualificacao;
use App\Services\Casos;
use App\Services\FluxoJuridico;
use App\Support\Dinheiro;
use App\Support\NumeroCnj;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use LogicException;

/**
 * Ações da ficha do caso: envolvidos com qualificação e conversão em
 * processo (núcleo D-06, D-70, D-72, D-74; D39, D40).
 */
class CasoFichaController extends Controller
{
    public function __construct(private Casos $casos) {}

    public function vincular(Request $request, Caso $caso): RedirectResponse
    {
        $this->exigirEdicao($caso);

        $dados = $request->validateWithBag('envolvido', [
            'contato_id' => ['required', 'integer', Rule::exists('contatos', 'id')->whereNull('deleted_at')],
            'qualificacao_id' => ['required', 'integer', Rule::exists('qualificacoes', 'id')->where('ativo', true)->whereNull('deleted_at')],
            'polo' => ['nullable', Rule::enum(Polo::class)],
        ], ['contato_id.required' => 'Escolha o contato.']);

        try {
            $this->casos->vincular(
                $caso,
                Contato::query()->findOrFail($dados['contato_id']),
                Qualificacao::query()->findOrFail($dados['qualificacao_id']),
                Polo::tryFrom((string) ($dados['polo'] ?? '')),
            );
        } catch (LogicException $erro) {
            return back()->withErrors(['contato_id' => $erro->getMessage()], 'envolvido');
        }

        return $this->voltar($caso, 'envolvidos', 'Envolvido incluído.');
    }

    public function desvincular(Caso $caso, int $vinculo): RedirectResponse
    {
        $this->exigirEdicao($caso);

        try {
            $this->casos->desvincular($caso, $vinculo);
        } catch (LogicException $erro) {
            return back()->withErrors(['envolvido' => $erro->getMessage()]);
        }

        return $this->voltar($caso, 'envolvidos', 'Envolvido retirado.');
    }

    public function alterarPolo(Request $request, Caso $caso, int $vinculo): RedirectResponse
    {
        $this->exigirEdicao($caso);

        $dados = $request->validate(['polo' => ['nullable', Rule::enum(Polo::class)]]);

        try {
            $this->casos->alterarPolo($caso, $vinculo, Polo::tryFrom((string) ($dados['polo'] ?? '')));
        } catch (LogicException $erro) {
            return back()->withErrors(['envolvido' => $erro->getMessage()]);
        }

        return $this->voltar($caso, 'envolvidos', 'Polo atualizado.');
    }

    /**
     * Caso vira processo: contatos, responsáveis, acesso e regra passam ao
     * processo; a descrição vira o objeto (D39).
     */
    public function converter(Request $request, Caso $caso, FluxoJuridico $fluxo): RedirectResponse
    {
        $this->exigirEdicao($caso);
        Gate::authorize('processos.criar');

        $request->merge(['numero_cnj' => NumeroCnj::normalizar($request->input('numero_cnj')) ?? $request->input('numero_cnj')]);

        $dados = $request->validateWithBag('conversao', [
            'tipo' => ['required', Rule::enum(TipoProcesso::class)],
            'numero_cnj' => [
                'nullable',
                'required_if:tipo,'.TipoProcesso::Judicial->value,
                'prohibited_if:tipo,'.TipoProcesso::Extrajudicial->value,
                function (string $atributo, mixed $valor, Closure $falhar): void {
                    if (filled($valor) && ! NumeroCnj::valido($valor)) {
                        $falhar('O número CNJ não é válido. Confira os 20 dígitos.');
                    }
                },
                Rule::unique('processos', 'numero_cnj'),
            ],
            'area_id' => ['required', Rule::exists('areas', 'id')->whereNull('deleted_at')],
            'tribunal' => ['nullable', 'string', 'max:30'],
            'orgao_julgador' => ['nullable', 'string', 'max:255'],
            'instancia' => ['nullable', Rule::enum(InstanciaProcesso::class)],
            'tipo_acao' => ['nullable', 'string', 'max:255'],
            'valor_causa' => ['nullable', 'string', 'max:20'],
            'data_distribuicao' => ['nullable', 'date'],
        ], [
            'numero_cnj.required_if' => 'Processo judicial precisa do número CNJ.',
            'numero_cnj.prohibited_if' => 'Processo extrajudicial não tem número CNJ.',
            'numero_cnj.unique' => 'Já existe um processo com este número CNJ.',
            'area_id.required' => 'Escolha a área do processo.',
        ]);

        if (filled($dados['valor_causa'] ?? null)) {
            $dados['valor_causa'] = Dinheiro::paraDecimal($dados['valor_causa']);

            if ($dados['valor_causa'] === null) {
                return back()->withErrors(['valor_causa' => 'Informe o valor da causa em reais, por exemplo 10.000,00.'], 'conversao')->withInput();
            }
        }

        if (filled($dados['tribunal'] ?? null)) {
            $dados['tribunal'] = mb_strtoupper($dados['tribunal']);
        }

        try {
            $processo = $fluxo->converterEmProcesso($caso, array_filter($dados, fn ($valor): bool => $valor !== null));
        } catch (LogicException|NumeroCnjInvalidoException $erro) {
            return back()->withErrors(['tipo' => $erro->getMessage()], 'conversao')->withInput();
        }

        $nome = $processo->numeroCnjFormatado() ?? 'extrajudicial';

        return $this->voltar($caso, 'informacoes', "Caso convertido no processo {$nome}.");
    }

    private function exigirEdicao(Caso $caso): void
    {
        Gate::authorize('casos.editar');
        Gate::authorize('ver-registro', $caso);
    }

    private function voltar(Caso $caso, string $aba, string $mensagem): RedirectResponse
    {
        return redirect()->to(route('casos.show', $caso).'?aba='.$aba)->with('status', $mensagem);
    }
}

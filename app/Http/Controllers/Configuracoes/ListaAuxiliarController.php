<?php

namespace App\Http\Controllers\Configuracoes;

use App\Enums\FormaCobranca;
use App\Enums\MostrarEtiquetaEm;
use App\Enums\TipoEtiqueta;
use App\Http\Controllers\Controller;
use App\Models\Qualificacao;
use App\Support\ListasAuxiliares;
use App\Support\NormalizadorBusca;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Configurações > Sistema > Listas: o administrador acrescenta, edita,
 * desativa e exclui itens das listas auxiliares (D38, D41).
 */
class ListaAuxiliarController extends Controller
{
    public function index(string $lista): View|RedirectResponse
    {
        // Caixas, formas de pagamento e categorias ficam em Configurações › Financeiro.
        if (in_array($lista, ListasAuxiliares::NO_FINANCEIRO, true)) {
            return redirect()->route('configuracoes.financeiro.index');
        }

        $definicao = $this->definicao($lista);

        return view('configuracoes.listas', [
            'listas' => ListasAuxiliares::paraTelaListas(),
            'lista' => $lista,
            'definicao' => $definicao,
            'itens' => $definicao['model']::query()->orderBy('nome')->get(),
            // Excluídos: aparecem para restaurar (só o administrador restaura, regra do model).
            'excluidos' => $definicao['model']::onlyTrashed()->orderBy('nome')->get(),
        ]);
    }

    public function restaurar(string $lista, int $id): RedirectResponse
    {
        $definicao = $this->definicao($lista);
        $item = $definicao['model']::onlyTrashed()->findOrFail($id);

        // Não restaura se já existe outro com o mesmo nome (ativo ou excluído).
        $this->garantirNomeUnico($definicao['model'], $item->nome, $item->getKey());
        $item->restore();

        return $this->voltar($lista, ucfirst($definicao['singular'])." \"{$item->nome}\" restaurada.");
    }

    public function store(Request $request, string $lista): RedirectResponse
    {
        $definicao = $this->definicao($lista);
        $dados = $this->validar($request, $lista);

        $this->garantirNomeUnico($definicao['model'], $dados['nome']);

        $definicao['model']::create($dados);

        return $this->voltar($lista, ucfirst($definicao['singular'])." \"{$dados['nome']}\" incluída.");
    }

    public function update(Request $request, string $lista, int $id): RedirectResponse
    {
        $definicao = $this->definicao($lista);
        $item = $definicao['model']::query()->findOrFail($id);
        $dados = [...$this->validar($request, $lista), 'ativo' => $request->boolean('ativo')];

        $this->garantirNomeUnico($definicao['model'], $dados['nome'], $item->getKey());
        $this->protegerQualificacaoCliente($item, $dados);
        $this->protegerItemDoSistema($item, desativando: ! $dados['ativo']);

        $item->update($dados);

        return $this->voltar($lista, ucfirst($definicao['singular'])." \"{$item->nome}\" atualizada.");
    }

    public function destroy(Request $request, string $lista, int $id): RedirectResponse
    {
        $definicao = $this->definicao($lista);
        $item = $definicao['model']::query()->findOrFail($id);

        $motivo = $request->validate(
            ['motivo' => ['required', 'string', 'max:500']],
            ['motivo.required' => 'Informe o motivo da exclusão.'],
        )['motivo'];

        $this->protegerQualificacaoCliente($item, ['ativo' => false, 'representa_cliente' => false]);
        $this->protegerItemDoSistema($item, desativando: true);

        $item->excluir($motivo);

        return $this->voltar($lista, ucfirst($definicao['singular'])." \"{$item->nome}\" excluída.");
    }

    /**
     * @return array{model: class-string<Model>, rotulo: string, singular: string}
     */
    private function definicao(string $lista): array
    {
        return ListasAuxiliares::buscar($lista) ?? abort(404);
    }

    /**
     * @return array<string, mixed>
     */
    private function validar(Request $request, string $lista): array
    {
        $regras = ['nome' => ['required', 'string', 'max:80']];

        if ($lista === 'qualificacoes') {
            $regras['representa_cliente'] = ['boolean'];
            $regras['parte_contraria'] = ['boolean'];
        }

        if ($lista === 'categorias-lancamento') {
            $regras['nome'] = ['required', 'string', 'max:80'];
        }

        if ($lista === 'formas-pagamento') {
            $regras['tipo'] = ['required', Rule::enum(FormaCobranca::class)];
        }

        if ($lista === 'etiquetas') {
            $regras['nome'] = ['required', 'string', 'max:60'];
            $regras['cor'] = ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'];
            $regras['tipo'] = ['nullable', Rule::enum(TipoEtiqueta::class)];
            $regras['mostrar_em'] = ['nullable', 'array'];
            $regras['mostrar_em.*'] = [Rule::enum(MostrarEtiquetaEm::class)];
        }

        $dados = $request->validate($regras, ['nome.required' => 'Informe o nome.', 'cor.regex' => 'Escolha uma cor válida.']);

        if ($lista === 'etiquetas') {
            $dados['tipo'] = $dados['tipo'] ?? TipoEtiqueta::Geral->value;
            // Nenhuma opção marcada significa "Todos": grava nulo, não uma lista vazia.
            $dados['mostrar_em'] = filled($dados['mostrar_em'] ?? null) ? array_values(array_unique($dados['mostrar_em'])) : null;
        }

        if ($lista === 'categorias-lancamento') {
            // Marcação de salário: a regra de rateio usa para excluir esses lançamentos da base.
            $dados['eh_salario'] = $request->boolean('eh_salario');
        }

        if ($lista === 'qualificacoes') {
            $dados['representa_cliente'] = $request->boolean('representa_cliente');
            $dados['parte_contraria'] = $request->boolean('parte_contraria');

            if ($dados['representa_cliente'] && $dados['parte_contraria']) {
                throw ValidationException::withMessages(['parte_contraria' => 'Uma qualificação não pode ser cliente e parte contrária ao mesmo tempo.']);
            }
        }

        return $dados;
    }

    /**
     * @param  class-string<Model>  $model
     *
     * @throws ValidationException
     */
    private function garantirNomeUnico(string $model, string $nome, ?int $ignorarId = null): void
    {
        $existente = $model::withTrashed()
            ->where('nome_busca', NormalizadorBusca::normalizar($nome))
            ->when($ignorarId, fn ($consulta) => $consulta->whereKeyNot($ignorarId))
            ->first();

        if ($existente !== null) {
            throw ValidationException::withMessages([
                'nome' => $existente->trashed()
                    ? "\"{$existente->nome}\" já existe, mas foi excluído. Peça a restauração em vez de criar de novo."
                    : "\"{$existente->nome}\" já existe na lista.",
            ]);
        }
    }

    /**
     * A abertura de processos precisa de uma qualificação ativa que
     * represente cliente (D39).
     *
     * @param  array<string, mixed>  $dados
     *
     * @throws ValidationException
     */
    private function protegerQualificacaoCliente(Model $item, array $dados): void
    {
        if (! $item instanceof Qualificacao || ! $item->representa_cliente || ! $item->ativo) {
            return;
        }

        $continuaValendo = ($dados['ativo'] ?? true) && ($dados['representa_cliente'] ?? true);
        $outras = Qualificacao::query()->where('representa_cliente', true)->where('ativo', true)->whereKeyNot($item->getKey())->exists();

        if (! $continuaValendo && ! $outras) {
            throw ValidationException::withMessages([
                'nome' => "\"{$item->nome}\" é a única qualificação de cliente ativa. Processos precisam dela.",
            ]);
        }
    }

    /**
     * Itens do sistema (ex.: os cinco estados básicos do prazo, D43) podem ser
     * renomeados, mas não excluídos nem desativados.
     *
     * @throws ValidationException
     */
    private function protegerItemDoSistema(Model $item, bool $desativando): void
    {
        if ($desativando && method_exists($item, 'eDoSistema') && $item->eDoSistema()) {
            throw ValidationException::withMessages([
                'nome' => "\"{$item->nome}\" é usado pelo sistema: pode ser renomeado, mas não excluído nem desativado.",
            ]);
        }
    }

    private function voltar(string $lista, string $mensagem): RedirectResponse
    {
        if (in_array($lista, ListasAuxiliares::NO_FINANCEIRO, true)) {
            return redirect()->route('configuracoes.financeiro.index')->with('status', $mensagem);
        }

        return redirect()->route('configuracoes.listas.index', $lista)->with('status', $mensagem);
    }
}

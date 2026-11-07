<?php

namespace App\Http\Controllers;

use App\Enums\InstanciaProcesso;
use App\Enums\NivelAcesso;
use App\Enums\PerfilContato;
use App\Enums\SituacaoProcesso;
use App\Enums\TipoPessoa;
use App\Enums\TipoProcesso;
use App\Models\Contato;
use App\Models\User;
use App\Services\CadastroContatos;
use App\Services\NomesDuplicados;
use App\Services\Processos;
use App\Support\Avisos;
use App\Support\NormalizadorBusca;
use App\Support\NumeroCnj;
use App\Support\TribunaisLoteOab;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Adição rápida de um processo a partir do resultado da consulta. Grava só o básico: sem área,
 * que fica pendente até alguém completar o cadastro. O cliente já cadastrado (mesmo nome) é usado;
 * se não existir, é criado como Cliente.
 */
class ProcessoRapidoController extends Controller
{
    public function create(Request $request): View
    {
        Gate::authorize('processos.criar');

        $dados = $request->validate([
            'numero' => ['required', 'string', 'max:40'],
            'tribunal' => ['nullable', 'string', 'max:10'],
            'orgao_julgador' => ['nullable', 'string', 'max:255'],
            'data_distribuicao' => ['nullable', 'date'],
        ]);

        return view('processos.adicionar', [
            'numero' => NumeroCnj::normalizar($dados['numero']),
            'tribunal' => $dados['tribunal'] ?? null,
            'orgaoJulgador' => $dados['orgao_julgador'] ?? null,
            'dataDistribuicao' => $dados['data_distribuicao'] ?? null,
            'usuarios' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Contatos cujo nome é igual ao informado (sem acento e sem diferença de maiúsculas).
     *
     * @return Collection<int, Contato>
     */
    private function contatosComNome(string $nome): Collection
    {
        $chave = NormalizadorBusca::normalizar($nome);

        return Contato::query()->orderBy('id')->get()
            ->filter(fn (Contato $contato): bool => NormalizadorBusca::normalizar($contato->nome) === $chave)
            ->values();
    }

    public function store(Request $request, Processos $processos, CadastroContatos $cadastro): RedirectResponse
    {
        Gate::authorize('processos.criar');

        $dados = $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'numero' => ['required', 'string', 'max:40'],
            'tribunal' => ['required', 'string', 'max:10'],
            'instancia' => ['nullable', Rule::enum(InstanciaProcesso::class)],
            'cliente' => ['required', 'string', 'max:255'],
            'cliente_codigo' => ['nullable', 'string', 'max:40'],
            'pasta' => ['nullable', 'string', 'max:30'],
            'responsaveis' => ['required', 'array', 'min:1'],
            'responsaveis.*' => ['integer', 'exists:users,id'],
            'orgao_julgador' => ['nullable', 'string', 'max:255'],
            'data_distribuicao' => ['nullable', 'date'],
            'ir_para_ficha' => ['nullable', 'boolean'],
        ]);

        $numero = NumeroCnj::normalizar($dados['numero']);

        if ($numero === null) {
            throw ValidationException::withMessages(['numero' => 'Informe um número CNJ válido (20 dígitos).']);
        }

        if (! TribunaisLoteOab::contem(mb_strtoupper($dados['tribunal']))) {
            throw ValidationException::withMessages(['tribunal' => 'Escolha um tribunal da lista.']);
        }

        $nomeCliente = trim($dados['cliente']);
        $encontrados = $this->contatosComNome($nomeCliente);

        if ($encontrados->count() > 1 && blank($request->input('cliente_codigo'))) {
            return redirect()->back()->withInput()
                ->with('opcoes_cliente', $encontrados->mapWithKeys(fn (Contato $contato): array => [$contato->codigo_publico => $contato->nome.' · '.($contato->cpf_cnpj ? $contato->cpfCnpjFormatado() : 'sem CPF/CNPJ')])->all())
                ->withErrors(['cliente_codigo' => 'Há mais de um contato com este nome. Escolha qual é.']);
        }

        $escolhido = blank($request->input('cliente_codigo')) ? null : $encontrados->firstWhere('codigo_publico', $request->input('cliente_codigo'));

        if ($encontrados->count() > 1 && $escolhido === null) {
            throw ValidationException::withMessages(['cliente_codigo' => 'Escolha um dos contatos com este nome.']);
        }

        $cliente = $escolhido ?? $encontrados->first()
            ?? $cadastro->criar(['nome' => $nomeCliente, 'tipo_pessoa' => TipoPessoa::Fisica->value, 'perfil' => PerfilContato::Cliente->value]);

        $processo = $processos->abrir(
            $cliente,
            [
                'criado_por' => $request->user()->id,
                'titulo' => $dados['titulo'],
                'tipo' => TipoProcesso::Judicial,
                'numero_cnj' => $numero,
                'tribunal' => mb_strtoupper($dados['tribunal']),
                'instancia' => $dados['instancia'] ?? InstanciaProcesso::PrimeiroGrau->value,
                'orgao_julgador' => $dados['orgao_julgador'] ?? null,
                'data_distribuicao' => $dados['data_distribuicao'] ?? null,
                'codigo_pasta' => $dados['pasta'] ?? null,
                'situacao' => SituacaoProcesso::Ativo,
                'nivel_acesso' => NivelAcesso::Publico,
                'area_id' => null,
            ],
            collect($dados['responsaveis'])->mapWithKeys(fn (int $id): array => [$id => ['papel' => null]])->all(),
        );

        if (app(NomesDuplicados::class)->processoTemHomonimo($processo)) {
            Avisos::paraAdministradores('nome_duplicado', 'Título duplicado', "O processo {$processo->titulo} tem outro cadastro com o mesmo título. Confira.", ['processo_id' => $processo->id]);
        }

        if ($request->boolean('ir_para_ficha')) {
            return redirect()->route('processos.show', $processo)->with('status', 'Processo adicionado. Falta completar o cadastro (área).');
        }

        return redirect()->route('processos.consulta')->with('status', 'Processo adicionado. Falta completar o cadastro (área).');
    }
}

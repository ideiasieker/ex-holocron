<?php

namespace App\Http\Controllers;

use App\Models\ModeloMensagem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Modelos de mensagem com texto formatado (editor WYSIWYG). Só quem edita configurações altera.
 */
class ModeloMensagemController extends Controller
{
    public function index(): View
    {
        return view('mensagens.modelos.index', [
            'modelos' => ModeloMensagem::query()->orderBy('nome')->get(),
        ]);
    }

    public function create(): View
    {
        return view('mensagens.modelos.form', ['modelo' => new ModeloMensagem(['ativo' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $this->validar($request);
        ModeloMensagem::query()->create([...$dados, 'nome_busca' => Str::lower(Str::ascii($dados['nome']))]);

        return redirect()->route('mensagens.modelos.index')->with('status', 'Modelo salvo.');
    }

    public function edit(ModeloMensagem $modelo): View
    {
        return view('mensagens.modelos.form', ['modelo' => $modelo]);
    }

    public function update(Request $request, ModeloMensagem $modelo): RedirectResponse
    {
        $dados = $this->validar($request);
        $modelo->update([...$dados, 'nome_busca' => Str::lower(Str::ascii($dados['nome']))]);

        return redirect()->route('mensagens.modelos.index')->with('status', 'Modelo atualizado.');
    }

    /**
     * @return array{nome: string, assunto: ?string, corpo: string, ativo: bool}
     */
    private function validar(Request $request): array
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'assunto' => ['nullable', 'string', 'max:255'],
            'corpo' => ['required', 'string', 'max:50000'],
            'ativo' => ['nullable', 'boolean'],
        ]);

        return [
            'nome' => $dados['nome'],
            'assunto' => $dados['assunto'] ?? null,
            'corpo' => $dados['corpo'],
            'ativo' => $request->boolean('ativo'),
        ];
    }
}

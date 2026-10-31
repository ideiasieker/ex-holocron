<?php

namespace App\Http\Controllers;

use App\Enums\SituacaoDocumentoSolicitado;
use App\Enums\TipoHonorario;
use App\Models\Atendimento;
use App\Models\AtendimentoDocumento;
use App\Models\AtendimentoProposta;
use App\Services\Atendimentos;
use App\Services\Tarefas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use LogicException;

/**
 * Ações da ficha do atendimento: proposta versionada, envio e aceite,
 * documentos solicitados, registros adicionais e tarefa sugerida
 * (núcleo D-81 a D-89; especificação 8.1).
 */
class AtendimentoFichaController extends Controller
{
    public function __construct(private Atendimentos $atendimentos) {}

    public function novaProposta(Request $request, Atendimento $atendimento): RedirectResponse
    {
        Gate::authorize('atendimento.editar');

        $dados = $request->validateWithBag('proposta', [
            'tipo_honorario' => ['required', Rule::enum(TipoHonorario::class)],
            'valor' => ['required', 'string', 'max:20'],
            'forma_pagamento' => ['nullable', 'string', 'max:255'],
            'condicoes' => ['nullable', 'string', 'max:5000'],
        ]);

        $dados['valor'] = $this->valorEmReais($dados['valor']);

        if ($dados['valor'] === null) {
            return back()->withErrors(['valor' => 'Informe o valor em reais, por exemplo 1.500,00.'], 'proposta')->withInput();
        }

        try {
            $proposta = $this->atendimentos->novaProposta($atendimento, $dados, $request->user());
        } catch (LogicException $erro) {
            return back()->withErrors(['valor' => $erro->getMessage()], 'proposta');
        }

        return $this->voltar($atendimento, 'proposta', "Versão {$proposta->versao} da proposta registrada.");
    }

    /**
     * Registra o envio e abre o WhatsApp ou o e-mail com o texto pronto (D-83).
     */
    public function enviarProposta(Request $request, Atendimento $atendimento, AtendimentoProposta $proposta): RedirectResponse
    {
        Gate::authorize('atendimento.editar');

        $dados = $request->validateWithBag('envio', [
            'canal' => ['required', 'in:whatsapp,email'],
            'campos' => ['required', 'array', 'min:1'],
            'campos.*' => [Rule::in(array_keys(Atendimentos::CAMPOS_ENVIO))],
        ], ['campos.required' => 'Escolha o que enviar.']);

        $link = $this->atendimentos->registrarEnvio($proposta, $dados['canal'], array_values(array_unique($dados['campos'])), $request->user());

        return redirect()->away($link);
    }

    public function aceitarProposta(Request $request, Atendimento $atendimento, AtendimentoProposta $proposta): RedirectResponse
    {
        Gate::authorize('atendimento.editar');
        Gate::authorize('casos.criar');

        try {
            $this->atendimentos->aceitar($proposta, $request->user());
        } catch (LogicException $erro) {
            return back()->withErrors(['aceite' => $erro->getMessage()]);
        }

        return $this->voltar($atendimento, 'proposta', 'Proposta aceita. O caso foi aberto com a tarefa Inicial de 15 dias.');
    }

    public function adicionarDocumento(Request $request, Atendimento $atendimento): RedirectResponse
    {
        Gate::authorize('atendimento.editar');

        $dados = $request->validateWithBag('documento', ['nome' => ['required', 'string', 'max:255']]);

        $atendimento->documentos()->create(['nome' => $dados['nome'], 'situacao' => SituacaoDocumentoSolicitado::Solicitado]);

        return $this->voltar($atendimento, 'documentos', 'Documento incluído na lista.');
    }

    public function atualizarDocumento(Request $request, Atendimento $atendimento, AtendimentoDocumento $documento): RedirectResponse
    {
        Gate::authorize('atendimento.editar');

        $dados = $request->validate(['situacao' => ['required', Rule::enum(SituacaoDocumentoSolicitado::class)]]);

        $documento->update($dados);

        return $this->voltar($atendimento, 'documentos', "\"{$documento->nome}\": {$documento->situacao->rotulo()}.");
    }

    public function removerDocumento(Atendimento $atendimento, AtendimentoDocumento $documento): RedirectResponse
    {
        Gate::authorize('atendimento.editar');

        $documento->excluir('Removido da lista de documentos do atendimento.');

        return $this->voltar($atendimento, 'documentos', "\"{$documento->nome}\" saiu da lista.");
    }

    public function adicionarRegistro(Request $request, Atendimento $atendimento): RedirectResponse
    {
        Gate::authorize('atendimento.editar');

        $dados = $request->validateWithBag('registro', ['texto' => ['required', 'string', 'max:10000']]);

        $atendimento->registros()->create(['texto' => $dados['texto'], 'autor_id' => $request->user()->id]);

        return $this->voltar($atendimento, 'registros', 'Registro incluído.');
    }

    /**
     * Tarefa sugerida ao salvar, criada só com a confirmação do usuário (D-81).
     */
    public function criarTarefa(Request $request, Atendimento $atendimento, Tarefas $tarefas): RedirectResponse
    {
        Gate::authorize('tarefas.criar');

        $dados = $request->validateWithBag('tarefa', [
            'descricao' => ['required', 'string', 'max:255'],
            'data' => ['required', 'date', 'after_or_equal:today'],
            'detalhes' => ['nullable', 'string', 'max:5000'],
            'responsaveis' => ['required', 'array', 'min:1'],
            'responsaveis.*' => ['integer', Rule::exists('users', 'id')->where('ativo', true)],
        ], [
            'responsaveis.required' => 'Escolha ao menos um responsável.',
            'data.after_or_equal' => 'A data não pode ser anterior a hoje.',
        ]);

        $tarefas->criarTarefaDoAtendimento(
            $atendimento,
            $dados['descricao'],
            Carbon::parse($dados['data']),
            array_values(array_unique(array_map('intval', $dados['responsaveis']))),
            $request->user(),
            $dados['detalhes'] ?? null,
        );

        return $this->voltar($atendimento, 'tarefas', 'Tarefa criada.');
    }

    /**
     * "1.500,00", "1500,5" ou "1500" viram 1500.00. Valor inválido vira null.
     */
    private function valorEmReais(string $texto): ?string
    {
        $limpo = str_replace(['R$', ' ', "\u{00A0}"], '', trim($texto));

        if (str_contains($limpo, ',')) {
            $limpo = str_replace(['.', ','], ['', '.'], $limpo);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $limpo) === 1) {
            // "1.500" é mil e quinhentos, não um e meio.
            $limpo = str_replace('.', '', $limpo);
        }

        if (! is_numeric($limpo) || (float) $limpo < 0) {
            return null;
        }

        return number_format((float) $limpo, 2, '.', '');
    }

    private function voltar(Atendimento $atendimento, string $aba, string $mensagem): RedirectResponse
    {
        return redirect()->to(route('atendimentos.show', $atendimento).'?aba='.$aba)->with('status', $mensagem);
    }
}

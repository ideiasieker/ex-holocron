<?php

namespace App\Http\Controllers;

use App\Enums\SituacaoDocumentoSolicitado;
use App\Enums\TipoHonorario;
use App\Models\Atendimento;
use App\Models\AtendimentoDocumento;
use App\Models\AtendimentoProposta;
use App\Models\FormaPagamento;
use App\Models\Processo;
use App\Services\Atendimentos;
use App\Services\FluxoJuridico;
use App\Services\Tarefas;
use App\Support\Dinheiro;
use App\Support\NumeroCnj;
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
            'forma_pagamento_id' => ['nullable', 'integer', 'exists:formas_pagamento,id'],
            'percentual_exito' => ['nullable', 'numeric', 'min:0.01', 'max:100'],
            'condicoes' => ['nullable', 'string', 'max:5000'],
        ]);

        // Forma com êxito precisa do percentual; as demais não guardam percentual.
        $forma = filled($dados['forma_pagamento_id'] ?? null) ? FormaPagamento::query()->find($dados['forma_pagamento_id']) : null;

        if ($forma?->tipo?->temExito() && blank($dados['percentual_exito'] ?? null)) {
            return back()->withErrors(['percentual_exito' => 'Informe o percentual de êxito para esta forma de pagamento.'], 'proposta')->withInput();
        }

        if (! $forma?->tipo?->temExito()) {
            $dados['percentual_exito'] = null;
        }

        $dados['valor'] = Dinheiro::paraDecimal($dados['valor']);

        if ($dados['valor'] === null) {
            return back()->withErrors(['valor' => 'Informe o valor em reais, por exemplo 1.500,00.'], 'proposta')->withInput();
        }

        try {
            $proposta = $this->atendimentos->novaProposta($atendimento, $dados, $request->user());
        } catch (LogicException $erro) {
            return back()->withErrors(['valor' => $erro->getMessage()], 'proposta');
        }

        return $this->voltar($atendimento, 'proposta', 'Proposta salva.');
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
        Gate::authorize('processos.criar');

        $dados = $request->validate([
            'casos' => ['nullable', 'array', 'max:20'],
            'casos.*.objeto' => ['nullable', 'string', 'max:255'],
            'casos.*.area_id' => ['nullable', Rule::exists('areas', 'id')->whereNull('deleted_at')],
            'casos.*.tarefa' => ['nullable', 'boolean'],
        ]);

        $casos = collect($dados['casos'] ?? [])
            ->map(fn (array $caso): array => [
                'objeto' => filled($caso['objeto'] ?? null) ? $caso['objeto'] : null,
                'area_id' => filled($caso['area_id'] ?? null) ? (int) $caso['area_id'] : null,
                'tarefa' => (bool) ($caso['tarefa'] ?? false),
            ])
            ->values()
            ->all();

        try {
            $processos = $this->atendimentos->aceitar($proposta, $request->user(), $casos);
        } catch (LogicException $erro) {
            return back()->withErrors(['aceite' => $erro->getMessage()]);
        }

        return $this->voltar($atendimento, 'proposta', count($processos) === 1
            ? 'Proposta aceita. O processo foi aberto na etapa Fazer.'
            : 'Proposta aceita. Foram abertos '.count($processos).' casos na etapa Fazer.');
    }

    public function abrirOutroCaso(Request $request, Atendimento $atendimento, FluxoJuridico $fluxo): RedirectResponse
    {
        Gate::authorize('atendimento.editar');
        Gate::authorize('processos.criar');

        $dados = $request->validate([
            'objeto' => ['nullable', 'string', 'max:255'],
            'area_id' => ['nullable', Rule::exists('areas', 'id')->whereNull('deleted_at')],
            'tarefa' => ['nullable', 'boolean'],
        ]);

        try {
            $fluxo->abrirOutroCaso(
                $atendimento,
                $request->user(),
                filled($dados['objeto'] ?? null) ? $dados['objeto'] : null,
                filled($dados['area_id'] ?? null) ? (int) $dados['area_id'] : null,
                (bool) ($dados['tarefa'] ?? false),
            );
        } catch (LogicException $erro) {
            return back()->withErrors(['caso' => $erro->getMessage()])->withInput();
        }

        return $this->voltar($atendimento, 'proposta', 'Caso aberto na etapa Fazer.');
    }

    public function associarProcesso(Request $request, Atendimento $atendimento): RedirectResponse
    {
        Gate::authorize('atendimento.editar');
        Gate::authorize('processos.editar');

        $dados = $request->validate(['processo' => ['required', 'string', 'max:40']]);

        $cnj = NumeroCnj::normalizar($dados['processo']);
        $processo = Processo::query()
            ->where('codigo_publico', $dados['processo'])
            ->when($cnj !== null, fn ($consulta) => $consulta->orWhere('numero_cnj', $cnj))
            ->first();

        if ($processo === null) {
            return back()->withErrors(['processo' => 'Nenhum processo encontrado com este número ou código.']);
        }

        Gate::authorize('ver-registro', $processo);

        $processo->forceFill(['atendimento_id' => $atendimento->id])->save();

        return $this->voltar($atendimento, 'proposta', 'Processo associado ao atendimento.');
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
     * Transforma o atendimento em processo na etapa Fazer.
     */
    public function criarProcesso(Atendimento $atendimento, FluxoJuridico $fluxo): RedirectResponse
    {
        Gate::authorize('processos.criar');

        try {
            $processo = $fluxo->abrirProcessoDoAtendimento($atendimento);
        } catch (LogicException $erro) {
            return back()->withErrors(['atendimento' => $erro->getMessage()]);
        }

        return redirect()->route('processos.show', $processo)->with('status', 'Processo criado na etapa Fazer.');
    }

    private function voltar(Atendimento $atendimento, string $aba, string $mensagem): RedirectResponse
    {
        return redirect()->to(route('atendimentos.show', $atendimento).'?aba='.$aba)->with('status', $mensagem);
    }
}

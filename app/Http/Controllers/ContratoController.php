<?php

namespace App\Http\Controllers;

use App\Exceptions\OneDriveException;
use App\Models\Atendimento;
use App\Models\Contato;
use App\Models\Contrato;
use App\Models\ModeloDocumento;
use App\Models\Processo;
use App\Services\Contratos;
use App\Services\GeracaoDocumento;
use App\Services\OneDrive;
use App\Support\Exportacao;
use App\Support\NumeroCnj;
use App\Support\OrdenarLista;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use LogicException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Contratos e procurações: cadastro do plano de pagamento e registro da assinatura, que gera os lançamentos.
 */
class ContratoController extends Controller
{
    public function __construct(private Contratos $contratos) {}

    public function index(Request $request): View|Response|StreamedResponse|BinaryFileResponse
    {
        $consulta = OrdenarLista::aplicar(Contrato::query()->with('contato:id,nome'), $request, [
            'cliente' => '(select contatos.nome from contatos where contatos.id = contratos.contato_id)',
            'tipo' => 'contratos.tipo',
            'inicial' => 'contratos.valor_inicial',
            'parcelas' => 'contratos.quantidade_parcelas',
            'situacao' => 'contratos.situacao',
        ], 'cliente');

        if (($formato = Exportacao::formato($request)) !== null) {
            $linhas = $consulta->get()->map(fn (Contrato $contrato): array => [
                $contrato->contato?->nome,
                $contrato->tipo === 'procuracao' ? 'Procuração' : 'Contrato',
                $contrato->valor_inicial !== null ? (float) $contrato->valor_inicial : null,
                $contrato->quantidade_parcelas ? $contrato->quantidade_parcelas.'x de R$ '.number_format((float) $contrato->valor_parcela, 2, ',', '.') : null,
                $contrato->situacao === 'assinado' ? 'Assinado em '.$contrato->data_assinatura?->format('d/m/Y') : 'Aguardando assinatura',
            ])->all();

            return Exportacao::responder($formato, 'contratos-'.now()->format('Y-m-d-His'), 'Contratos e procurações', ['Cliente', 'Tipo', 'Valor inicial', 'Parcelas', 'Situação'], $linhas);
        }

        return view('contratos.index', [
            'contratos' => $consulta->paginate(30),
            'modelos' => ModeloDocumento::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome', 'tipo']),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('financeiro.criar');

        $atendimento = filled($request->query('atendimento'))
            ? Atendimento::query()->with(['contatos:id,nome', 'propostas' => fn ($propostas) => $propostas->latest('versao')->limit(1)])->find($request->query('atendimento'))
            : null;
        $proposta = $atendimento?->propostas->first();

        $contratoPendente = filled($request->query('contrato'))
            ? Contrato::query()->with('contato:id,nome,codigo_pasta')->find($request->query('contrato'))
            : null;

        // Dados de cada atendimento para preencher o formulário na hora, sem recarregar a página.
        $atendimentosMapa = Atendimento::query()->latest('id')->limit(300)
            ->with(['contatos:id,nome', 'propostas' => fn ($propostas) => $propostas->latest('versao')->limit(1)->with('formaPagamento:id,nome')])
            ->get()
            ->mapWithKeys(fn (Atendimento $atendimentoItem): array => [$atendimentoItem->id => [
                'contato_id' => $atendimentoItem->contatos->firstWhere('pivot.principal', true)?->id ?? $atendimentoItem->contatos->first()?->id,
                'valor' => $atendimentoItem->propostas->first()?->valor,
                'forma' => $atendimentoItem->propostas->first()?->formaPagamento?->nome ?? $atendimentoItem->propostas->first()?->forma_pagamento,
                'poderes' => $atendimentoItem->poderes_procuracao,
                'clausulas' => $atendimentoItem->clausulas_contrato,
            ]])
            ->all();

        return view('contratos.form', [
            'contratoPendente' => $contratoPendente,
            'atendimentosMapa' => $atendimentosMapa,
            'modelos' => ModeloDocumento::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome', 'tipo']),
            'contatos' => Contato::query()->orderBy('nome')->limit(500)->get(['id', 'nome']),
            'atendimentos' => Atendimento::query()->latest('id')->limit(300)->get(['id', 'descricao']),
            'processos' => Processo::query()->visiveisPara($request->user())->with('contatos:id,nome')->latest('id')->limit(300)->get(),
            'atendimentoSelecionado' => $atendimento,
            'preenchimento' => [
                'contato_id' => $atendimento?->contatos->firstWhere('pivot.principal', true)?->id ?? $atendimento?->contatos->first()?->id,
                'valor_inicial' => $proposta?->valor,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('financeiro.criar');

        $dados = $request->validate([
            'contato_id' => ['required', 'integer', 'exists:contatos,id'],
            'atendimento_id' => ['nullable', 'integer', 'exists:atendimentos,id'],
            'tipo' => ['required', 'in:contrato,procuracao'],
            'valor_inicial' => ['nullable', 'numeric', 'min:0'],
            'valor_parcela' => ['nullable', 'numeric', 'min:0'],
            'quantidade_parcelas' => ['nullable', 'integer', 'min:0', 'max:60'],
            'dia_vencimento' => ['nullable', 'integer', 'between:1,28'],
            'processos' => ['nullable', 'array'],
            'processos.*' => ['integer', 'exists:processos,id'],
            'modelo_id' => ['nullable', 'integer', 'exists:modelos_documento,id'],
        ]);

        $contrato = Contrato::query()->create([
            'contato_id' => $dados['contato_id'],
            'atendimento_id' => $dados['atendimento_id'] ?? null,
            'tipo' => $dados['tipo'],
            'situacao' => Contrato::GERADO,
            'valor_inicial' => $dados['valor_inicial'] ?? null,
            'valor_parcela' => $dados['valor_parcela'] ?? null,
            'quantidade_parcelas' => $dados['quantidade_parcelas'] ?? 0,
            'dia_vencimento' => $dados['dia_vencimento'] ?? null,
        ]);
        $contrato->processos()->sync($dados['processos'] ?? []);

        // Fluxo único: se um modelo foi escolhido, a prévia já é gerada aqui, sem trocar de tela.
        if (filled($dados['modelo_id'] ?? null)) {
            $modelo = ModeloDocumento::query()->where('ativo', true)->where('tipo', $contrato->tipo)->findOrFail($dados['modelo_id']);

            try {
                $previa = app(GeracaoDocumento::class)->gerarPrevia($contrato, $modelo, $request->user());
            } catch (LogicException|OneDriveException $erro) {
                return redirect()->route('contratos.create', ['contrato' => $contrato->id])->withErrors(['modelo_id' => $erro->getMessage()]);
            }

            $this->guardarPrevia($contrato, $modelo, $previa);

            return redirect()->route('contratos.create', ['contrato' => $contrato->id])->with('status', 'Prévia gerada. Confira o PDF e confirme para gerar o documento final.');
        }

        return redirect()->route('contratos.create', ['contrato' => $contrato->id])->with('status', 'Contrato cadastrado. Escolha o modelo e gere a prévia quando quiser.');
    }

    public function vincularProcesso(Request $request, Contrato $contrato, Contratos $contratos): RedirectResponse
    {
        Gate::authorize('financeiro.criar');

        $dados = $request->validate(['processo' => ['required', 'string', 'max:40']]);

        $cnj = NumeroCnj::normalizar($dados['processo']);
        $processo = Processo::query()
            ->visiveisPara($request->user())
            ->where(fn ($consulta) => $consulta->where('codigo_publico', $dados['processo'])
                ->when($cnj !== null, fn ($busca) => $busca->orWhere('numero_cnj', $cnj)))
            ->first();

        if ($processo === null) {
            return back()->withErrors(['processo' => 'Nenhum processo visível para você com este número.']);
        }

        $contratos->vincularProcesso($contrato, $processo);

        return back()->with('status', 'Processo vinculado ao contrato. Os lançamentos pendentes passaram a apontar para ele.');
    }

    /**
     * Gera o documento a partir de um modelo ativo do mesmo tipo, na pasta "Contratos" do cliente.
     */
    public function gerar(Request $request, Contrato $contrato, GeracaoDocumento $geracao): RedirectResponse
    {
        Gate::authorize('financeiro.criar');

        $dados = $request->validate(['modelo_id' => ['required', 'integer', 'exists:modelos_documento,id']]);
        $modelo = ModeloDocumento::query()->where('ativo', true)->where('tipo', $contrato->tipo)->findOrFail($dados['modelo_id']);

        try {
            $documento = $geracao->gerar($contrato, $modelo, $request->user());
        } catch (LogicException|OneDriveException $erro) {
            return back()->withErrors(['modelo_id' => $erro->getMessage()]);
        }

        return back()->with('status', "Documento gerado: {$documento->nome} (.docx e .pdf na pasta Contratos).");
    }

    /**
     * Prévia para conferir: gera o .docx e o .pdf com o timbre e a paginação do modelo, sem registrar o documento.
     */
    public function previa(Request $request, Contrato $contrato, GeracaoDocumento $geracao): RedirectResponse
    {
        Gate::authorize('financeiro.criar');

        $dados = $request->validate(['modelo_id' => ['required', 'integer', 'exists:modelos_documento,id']]);
        $modelo = ModeloDocumento::query()->where('ativo', true)->where('tipo', $contrato->tipo)->findOrFail($dados['modelo_id']);

        try {
            $previa = $geracao->gerarPrevia($contrato, $modelo, $request->user());
        } catch (LogicException|OneDriveException $erro) {
            return back()->withErrors(['modelo_id' => $erro->getMessage()]);
        }

        $this->guardarPrevia($contrato, $modelo, $previa);

        return back()->with('status', 'Prévia gerada. Confira o PDF e confirme para gerar o documento final.');
    }

    /**
     * Confirma a última prévia deste contrato: o arquivo recebe o nome final e vira documento gerado.
     */
    public function confirmarPrevia(Request $request, Contrato $contrato, GeracaoDocumento $geracao): RedirectResponse
    {
        Gate::authorize('financeiro.criar');

        if ($contrato->previa_docx_item_id === null) {
            return back()->withErrors(['modelo_id' => 'Não há prévia para confirmar. Gere a prévia de novo.']);
        }

        $modelo = ModeloDocumento::query()->findOrFail($contrato->previa_modelo_id);
        $previa = [
            'nome' => $contrato->previa_nome,
            'docx_item_id' => $contrato->previa_docx_item_id,
            'pdf_item_id' => $contrato->previa_pdf_item_id,
            'pdf_web_url' => $contrato->previa_pdf_web_url,
            'pasta' => $geracao->pastaDeContratos($contrato->contato, $request->user()),
        ];

        try {
            $documento = $geracao->confirmarPrevia($contrato, $modelo, $previa, $request->user());
        } catch (LogicException|OneDriveException $erro) {
            return back()->withErrors(['modelo_id' => $erro->getMessage()]);
        }

        $contrato->update(['previa_modelo_id' => null, 'previa_nome' => null, 'previa_docx_item_id' => null, 'previa_pdf_item_id' => null, 'previa_pdf_web_url' => null]);

        return back()->with('status', "Documento gerado: {$documento->nome} (.docx e .pdf na pasta Contratos).");
    }

    /**
     * Registra a assinatura do cliente e gera a inicial e as parcelas no Financeiro.
     */
    public function assinar(Request $request, Contrato $contrato): RedirectResponse
    {
        Gate::authorize('financeiro.criar');

        $dados = $request->validate(['data_assinatura' => ['required', 'date']]);
        $this->contratos->registrarAssinatura($contrato, Carbon::parse($dados['data_assinatura']), $request->user());

        return redirect()->route('contratos.index')->with('status', 'Assinatura registrada e lançamentos gerados no Financeiro.');
    }

    /**
     * Via assinada (PDF) do contrato ou da procuração: guarda na pasta Contratos com o nome "- Assinado" ou
     * "- Assinada" e registra a assinatura, o que gera os lançamentos (D-assinatura do contrato).
     */
    public function enviarAssinado(Request $request, Contrato $contrato, GeracaoDocumento $geracao, OneDrive $onedrive): RedirectResponse
    {
        Gate::authorize('financeiro.criar');

        $dados = $request->validate([
            'arquivo' => ['required', 'file', 'mimes:pdf', 'max:20480'],
            'data_assinatura' => ['nullable', 'date'],
        ], ['arquivo.mimes' => 'Envie a via assinada em PDF.', 'arquivo.max' => 'O PDF pode ter no máximo 20 MB.']);

        if ($contrato->documento_assinado_item_id !== null) {
            return back()->withErrors(['arquivo' => 'Esta via já foi enviada assinada.']);
        }

        $data = Carbon::parse($dados['data_assinatura'] ?? now()->toDateString());
        $sufixo = $contrato->tipo === 'procuracao' ? ' - Assinada' : ' - Assinado';
        $pasta = $geracao->pastaDeContratos($contrato->contato, $request->user());
        $item = $onedrive->enviarArquivo($pasta, $geracao->nomeBase($contrato, $data).$sufixo.'.pdf', (string) file_get_contents($dados['arquivo']->getRealPath()));

        $contrato->update(['documento_assinado_item_id' => $item['id'], 'documento_assinado_nome' => $item['name'] ?? null]);
        $this->contratos->registrarAssinatura($contrato, $data, $request->user());

        return redirect()->route('contratos.index')->with('status', 'Via assinada guardada no OneDrive e assinatura registrada.');
    }

    /**
     * Guarda a prévia no próprio contrato, para ela não se perder ao trocar de tela.
     *
     * @param  array{nome: string, docx_item_id: string, pdf_item_id: string, pdf_web_url: ?string, pasta: string}  $previa
     */
    private function guardarPrevia(Contrato $contrato, ModeloDocumento $modelo, array $previa): void
    {
        $contrato->update([
            'previa_modelo_id' => $modelo->id,
            'previa_nome' => $previa['nome'],
            'previa_docx_item_id' => $previa['docx_item_id'],
            'previa_pdf_item_id' => $previa['pdf_item_id'],
            'previa_pdf_web_url' => $previa['pdf_web_url'],
        ]);
    }
}

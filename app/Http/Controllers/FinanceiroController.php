<?php

namespace App\Http\Controllers;

use App\Enums\EscopoRegraRateio;
use App\Enums\Perfil;
use App\Enums\SituacaoLancamento;
use App\Enums\SituacaoRateio;
use App\Enums\TipoBeneficiario;
use App\Enums\TipoLancamento;
use App\Exceptions\RateioInvalidoException;
use App\Models\Area;
use App\Models\BloqueioHonorario;
use App\Models\Caixa;
use App\Models\CategoriaLancamento;
use App\Models\Contato;
use App\Models\EscritorioDados;
use App\Models\FormaPagamento;
use App\Models\Lancamento;
use App\Models\LancamentoRateio;
use App\Models\MeioPagamento;
use App\Models\RegraRateio;
use App\Models\User;
use App\Services\AcertoMensalHonorarios;
use App\Services\BloqueiosHonorario;
use App\Services\Financeiro;
use App\Services\RegrasRateio;
use App\Support\Dinheiro;
use App\Support\Exportacao;
use App\Support\OrdenarLista;
use App\Support\Periodo;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use LogicException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Financeiro (bloco D): Lançamentos, Honorários (painel e regras de rateio)
 * e Livro Caixa (com o painel de bloqueios). As regras de negócio ficam nos
 * serviços Financeiro, RegrasRateio e BloqueiosHonorario (D11 a D25, D46,
 * D51, D52).
 */
class FinanceiroController extends Controller
{
    public function __construct(private Financeiro $financeiro) {}

    // ---------------------------------------------------------------- Lançamentos

    public function lancamentos(Request $request): View|Response|StreamedResponse|BinaryFileResponse
    {
        $filtros = $request->validate([
            'modo' => ['nullable', 'in:lista,dia,semana,mes,ano'],
            'data' => ['nullable', 'date'],
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date', 'after_or_equal:de'],
            'tipo' => ['nullable', Rule::enum(TipoLancamento::class)],
            'formato' => ['nullable', 'in:'.implode(',', Exportacao::FORMATOS)],
            'situacao' => ['nullable', 'array'],
            'situacao.*' => ['in:pago,a_pagar,vencido'],
            'caixa' => ['nullable', 'array'],
            'caixa.*' => ['integer'],
            'q' => ['nullable', 'string', 'max:100'],
            'por_pagina' => ['nullable', 'in:10,25,50,100'],
        ]);

        $modo = $filtros['modo'] ?? 'mes';
        // Sem período escolhido, a lista mostra todos os lançamentos.
        $semPeriodo = ! isset($filtros['modo']) && ! filled($filtros['de'] ?? null);
        $periodo = Periodo::calcular($modo, Carbon::parse($filtros['data'] ?? today())->startOfDay(), $filtros['de'] ?? null, $filtros['ate'] ?? null);

        if ($modo === 'mes') {
            // No financeiro, o mês é o mês de competência, sem as bordas da semana.
            $referencia = Carbon::parse($filtros['data'] ?? today());
            $periodo['de'] = $referencia->copy()->startOfMonth();
            $periodo['ate'] = $referencia->copy()->endOfMonth()->startOfDay();
        }

        $lancamentos = Lancamento::query()
            ->with(['processo:id,codigo_publico,numero_cnj,objeto', 'contato:id,codigo_publico,nome', 'meioPagamento:id,nome'])
            ->when(! $semPeriodo, fn ($consulta) => $consulta->whereBetween('data_competencia', [$periodo['de']->copy()->startOfDay(), $periodo['ate']->copy()->endOfDay()]))
            ->when($filtros['tipo'] ?? null, fn ($consulta, $tipo) => $consulta->where('tipo', $tipo))
            ->when(filled($filtros['situacao'] ?? null), fn ($consulta) => $this->porSituacaoDePagamento($consulta, $filtros['situacao']))
            ->when(filled($filtros['caixa'] ?? null), fn ($consulta) => $consulta->whereIn('caixa_id', $filtros['caixa']))
            ->when(mb_strlen(trim($filtros['q'] ?? '')) >= 2, fn ($consulta) => $consulta->where('descricao', 'like', '%'.trim($filtros['q']).'%'))
            ->orderByDesc('data_competencia')
            ->orderByDesc('id');

        if (($formato = Exportacao::formato($request)) !== null) {
            $linhas = $lancamentos->get()->map(fn (Lancamento $lancamento): array => [
                $lancamento->data_competencia?->format('d/m/Y'),
                $lancamento->descricao,
                $lancamento->tipo->rotulo(),
                $lancamento->contato?->nome,
                $lancamento->processo?->numeroCnjFormatado() ?? $lancamento->processo?->codigo_pasta,
                $lancamento->situacao->rotulo(),
                (float) $lancamento->valor,
            ])->all();

            return Exportacao::responder($formato, 'lancamentos-'.now()->format('Y-m-d-His'), 'Lançamentos', ['Competência', 'Descrição', 'Tipo', 'Contato', 'Processo', 'Situação', 'Valor'], $linhas);
        }

        $lancamentos = $lancamentos->paginate((int) ($filtros['por_pagina'] ?? 25))->withQueryString();

        // KPIs do período: entradas e saídas, já recebidas/pagas e ainda não.
        $movimentos = Lancamento::query()
            ->whereBetween('data_competencia', [$periodo['de']->copy()->startOfDay(), $periodo['ate']->copy()->endOfDay()])
            ->where('situacao', '!=', SituacaoLancamento::Cancelado)
            ->get(['tipo', 'situacao', 'valor', 'valor_pago']);
        $kpis = [
            'entradas_recebidas' => (float) $movimentos->where('tipo', TipoLancamento::Receita)->sum(fn (Lancamento $l): float => (float) $l->valor_pago),
            'entradas_previstas' => (float) $movimentos->where('tipo', TipoLancamento::Receita)->sum(fn (Lancamento $l): float => max(0, (float) $l->valor - (float) $l->valor_pago)),
            'saidas_pagas' => (float) $movimentos->where('tipo', TipoLancamento::Despesa)->sum(fn (Lancamento $l): float => (float) $l->valor_pago),
            'saidas_a_pagar' => (float) $movimentos->where('tipo', TipoLancamento::Despesa)->sum(fn (Lancamento $l): float => max(0, (float) $l->valor - (float) $l->valor_pago)),
        ];

        $totais = Lancamento::query()
            ->whereBetween('data_competencia', [$periodo['de']->copy()->startOfDay(), $periodo['ate']->copy()->endOfDay()])
            ->where('situacao', '!=', SituacaoLancamento::Cancelado)
            ->selectRaw('tipo, sum(valor) as total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo');

        return view('financeiro.lancamentos', [
            'caixas' => Caixa::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
            'estagiarios' => User::query()->where('perfil', Perfil::Estagiario)->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'categorias' => CategoriaLancamento::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome', 'eh_salario']),
            'lancamentos' => $lancamentos,
            'periodo' => $periodo,
            'modo' => $modo,
            'receitas' => (float) ($totais[TipoLancamento::Receita->value] ?? 0),
            'despesas' => (float) ($totais[TipoLancamento::Despesa->value] ?? 0),
            'kpis' => $kpis,
        ]);
    }

    public function novo(): View
    {
        Gate::authorize('financeiro.criar');

        return view('financeiro.lancamento-form', [
            'areas' => Area::query()->orderBy('nome')->get(['id', 'nome']),
            'formasPagamento' => MeioPagamento::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
            'formasCobranca' => FormaPagamento::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
            'caixas' => Caixa::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
            'estagiarios' => User::query()->where('perfil', Perfil::Estagiario)->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'categorias' => CategoriaLancamento::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome', 'eh_salario']),
            'regras' => RegraRateio::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
            'escolheRegra' => Gate::allows('administrar-financeiro'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('financeiro.criar');

        $dados = $request->validate([
            'tipo' => ['required', Rule::enum(TipoLancamento::class)],
            'honorario' => ['boolean'],
            'categoria' => ['nullable', 'string', 'max:60'],
            'descricao' => ['required', 'string', 'max:255'],
            'valor' => ['required', 'string', 'max:20'],
            'data_competencia' => ['required', 'date'],
            'data_vencimento' => ['nullable', 'date'],
            'processo_id' => ['nullable', 'integer', 'exists:processos,id'],
            'contato_id' => ['required', 'integer', 'exists:contatos,id'],
            'meio_pagamento_id' => ['nullable', 'integer', 'exists:meios_pagamento,id'],
            'forma_pagamento_id' => ['nullable', 'integer', 'exists:formas_pagamento,id'],
            'valor_recebido' => ['nullable', 'string', 'max:20'],
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
            'caixa_id' => ['nullable', 'integer', 'exists:caixas,id'],
            'regra_rateio_id' => ['nullable', 'integer', 'exists:regras_rateio,id'],
            'parcelas' => ['nullable', 'integer', 'min:1', 'max:24'],
            'estagiario_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('perfil', Perfil::Estagiario->value)],
        ]);

        $valor = Dinheiro::paraDecimal($dados['valor']);

        if ($valor === null || (float) $valor <= 0) {
            throw ValidationException::withMessages(['valor' => 'Informe um valor maior que zero.']);
        }

        // Valor recebido: o que entrou de fato, sem taxas bancárias e de crédito. A diferença não é cobrada do cliente.
        $valorRecebido = filled($dados['valor_recebido'] ?? null) ? Dinheiro::paraDecimal($dados['valor_recebido']) : null;

        if ($valorRecebido !== null && ((float) $valorRecebido <= 0 || (float) $valorRecebido > (float) $valor)) {
            throw ValidationException::withMessages(['valor_recebido' => 'O valor recebido precisa ser maior que zero e não pode passar do valor cobrado.']);
        }

        $dados['valor_recebido'] = $valorRecebido;

        if (! Gate::allows('administrar-financeiro')) {
            unset($dados['regra_rateio_id']);
        }

        $parcelas = (int) ($dados['parcelas'] ?? 1);

        if ($parcelas > 1 && $valorRecebido !== null) {
            throw ValidationException::withMessages(['valor_recebido' => 'Informe o valor recebido em cada parcela depois, no pagamento. Num lançamento parcelado, não é possível informar aqui.']);
        }

        unset($dados['parcelas'], $dados['valor']);
        $dados['honorario'] = $request->boolean('honorario') && $dados['tipo'] === TipoLancamento::Receita->value;
        $dados = array_filter($dados, fn ($campo): bool => $campo !== null && $campo !== '');

        if ($parcelas > 1) {
            // Parcelas iguais em centavos; a diferença fica na última.
            $centavos = (int) round(((float) $valor) * 100);
            $parte = intdiv($centavos, $parcelas);
            $valores = array_fill(0, $parcelas, $parte / 100);
            $valores[$parcelas - 1] = ($centavos - $parte * ($parcelas - 1)) / 100;

            // Datas e valores informados em cada parcela (opcionais): sem eles, divisão igual e datas mensais.
            $datasInformadas = array_slice((array) $request->input('parcelas_data', []), 0, $parcelas);
            $valoresInformados = array_slice((array) $request->input('parcelas_valor', []), 0, $parcelas);
            $datas = null;

            if (collect($datasInformadas)->filter()->isNotEmpty()) {
                $datas = collect(range(0, $parcelas - 1))->map(fn (int $i): string => $datasInformadas[$i] ?? '')->all();

                if (in_array('', $datas, true)) {
                    throw ValidationException::withMessages(['parcelas_data' => 'Informe a data de todas as parcelas.']);
                }
            }

            if (collect($valoresInformados)->filter(fn ($v): bool => filled($v))->isNotEmpty()) {
                $valores = collect(range(0, $parcelas - 1))->map(fn (int $i): float => (float) (Dinheiro::paraDecimal($valoresInformados[$i] ?? '') ?? 0))->all();

                if (abs(array_sum($valores) - (float) $valor) > 0.005) {
                    throw ValidationException::withMessages(['parcelas_valor' => 'A soma das parcelas precisa ser igual ao valor total ('.number_format((float) $valor, 2, ',', '.').').']);
                }
            }

            $primeiro = Carbon::parse($datas[0] ?? ($dados['data_vencimento'] ?? $dados['data_competencia']));
            $lancamento = $this->financeiro->lancarParcelas($dados, $valores, $primeiro, $request->user(), $datas)->first();
        } else {
            $lancamento = $this->financeiro->lancar([...$dados, 'valor' => $valor], $request->user());
        }

        return redirect()->route('financeiro.lancamentos.show', $lancamento)->with('status', $parcelas > 1 ? "Lançado em {$parcelas} parcelas." : 'Lançamento criado.');
    }

    public function show(Request $request, Lancamento $lancamento): View
    {
        $lancamento->load(['processo', 'contato', 'regraRateio', 'rateio.valorRetido']);
        $veTudo = Gate::allows('administrar-financeiro');
        $usuario = $request->user();

        // Cada beneficiário vê só a própria linha (especificação 7.2; D51).
        $linhas = $lancamento->rateio->filter(fn (LancamentoRateio $linha): bool => $veTudo
            || ($linha->beneficiario_tipo === TipoBeneficiario::Usuario && $linha->beneficiario_id === $usuario->id));

        $nomes = [
            TipoBeneficiario::Usuario->value => User::query()->whereIn('id', $linhas->where('beneficiario_tipo', TipoBeneficiario::Usuario)->pluck('beneficiario_id'))->pluck('name', 'id'),
            TipoBeneficiario::Contato->value => Contato::query()->whereIn('id', $linhas->where('beneficiario_tipo', TipoBeneficiario::Contato)->pluck('beneficiario_id'))->pluck('nome', 'id'),
        ];

        return view('financeiro.lancamento', [
            'lancamento' => $lancamento,
            'linhas' => $linhas,
            'nomes' => $nomes,
            'veTudo' => $veTudo,
            'regras' => $veTudo ? RegraRateio::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']) : collect(),
        ]);
    }

    public function informar(Request $request, Lancamento $lancamento): RedirectResponse
    {
        Gate::authorize('financeiro.editar');
        $this->financeiro->informarPagamento($lancamento, $request->user());

        return back()->with('status', 'Pagamento informado. O administrador aprova a baixa.');
    }

    public function recibos(): View
    {
        $lancamentos = Lancamento::query()
            ->where('situacao', SituacaoLancamento::Pago)
            ->with('contato:id,nome')
            ->orderByDesc('data_pagamento')
            ->orderByDesc('id')
            ->paginate(30);

        return view('financeiro.recibos', ['lancamentos' => $lancamentos]);
    }

    public function recibo(Lancamento $lancamento): View
    {
        abort_unless($lancamento->situacao === SituacaoLancamento::Pago, 404, 'Só há recibo de lançamento pago.');

        $lancamento->load(['contato:id,nome', 'processo:id,numero_cnj,objeto']);

        return view('financeiro.recibo', [
            'lancamento' => $lancamento,
            'escritorio' => EscritorioDados::atual(),
        ]);
    }

    public function pagar(Request $request, Lancamento $lancamento): RedirectResponse
    {
        $dados = $request->validate([
            'data_pagamento' => ['nullable', 'date', 'before_or_equal:today'],
            'valor' => ['nullable', 'string', 'max:20'],
            'meio_pagamento_id' => ['nullable', 'integer', 'exists:meios_pagamento,id'],
        ]);

        $valor = filled($dados['valor'] ?? null) ? Dinheiro::paraDecimal($dados['valor']) : null;

        return $this->tentar(fn () => $this->financeiro->registrarPagamento(
            $lancamento,
            $request->user(),
            isset($dados['data_pagamento']) ? Carbon::parse($dados['data_pagamento']) : null,
            $valor !== null ? (float) $valor : null,
            $dados['meio_pagamento_id'] ?? null,
        ), 'Baixa registrada.');
    }

    public function regra(Request $request, Lancamento $lancamento): RedirectResponse
    {
        $dados = $request->validate(['regra_rateio_id' => ['required', 'integer', 'exists:regras_rateio,id']]);

        return $this->tentar(fn () => $this->financeiro->selecionarRegra($lancamento, RegraRateio::query()->findOrFail($dados['regra_rateio_id']), $request->user()), 'Regra aplicada e rateio congelado.');
    }

    public function pagarHonorario(Request $request, LancamentoRateio $linha): RedirectResponse
    {
        return $this->tentar(fn () => $this->financeiro->pagarHonorario($linha, $request->user()), 'Honorário pago.');
    }

    // ---------------------------------------------------------------- Honorários

    public function honorarios(Request $request): View
    {
        $veTudo = Gate::allows('administrar-financeiro');

        // Rateio cujo lançamento foi excluído (soft delete) não entra: a relação viria nula.
        $minhas = LancamentoRateio::query()
            ->with('lancamento:id,codigo_publico,descricao,data_competencia,situacao')
            ->whereHas('lancamento')
            ->where('beneficiario_tipo', TipoBeneficiario::Usuario)
            ->where('beneficiario_id', $request->user()->id)
            ->latest('id')
            ->limit(50)
            ->get();

        return view('financeiro.honorarios', [
            'veTudo' => $veTudo,
            'painel' => $veTudo ? $this->financeiro->painelHonorarios() : collect(),
            'minhas' => $minhas,
            'regras' => Gate::allows('gerir-regras-rateio') ? RegraRateio::query()->with(['itens', 'area:id,nome'])->orderByDesc('ativo')->orderBy('nome')->get() : collect(),
            'aPagar' => $veTudo ? LancamentoRateio::query()
                ->with('lancamento:id,codigo_publico,descricao,situacao')
                ->whereIn('situacao', ['previsto', 'liberado'])
                ->whereHas('lancamento', fn ($consulta) => $consulta->where('situacao', SituacaoLancamento::Pago))
                ->orderBy('id')
                ->limit(100)
                ->get() : collect(),
            'nomes' => User::query()->pluck('name', 'id'),
            'contatos' => Contato::query()->whereIn('id', LancamentoRateio::query()->where('beneficiario_tipo', TipoBeneficiario::Contato)->select('beneficiario_id'))->pluck('nome', 'id'),
            'kpisMes' => $this->kpisDeHonorariosDoMes(),
            'aPagarPorUsuario' => $veTudo ? $this->aPagarPorUsuario() : collect(),
        ]);
    }

    // As regras de rateio são geridas em Configurações › Financeiro.
    public function novaRegra(?RegraRateio $regra = null): RedirectResponse
    {
        Gate::authorize('gerir-regras-rateio');

        return redirect()->route('configuracoes.financeiro.index');
    }

    public function editarRegra(RegraRateio $regra): RedirectResponse
    {
        return $this->novaRegra($regra);
    }

    public function salvarRegra(Request $request, RegrasRateio $regras, ?RegraRateio $regra = null): RedirectResponse
    {
        Gate::authorize('gerir-regras-rateio');

        $dados = $request->validate([
            'nome' => [$regra ? 'nullable' : 'required', 'string', 'max:255'],
            'escopo' => [$regra ? 'nullable' : 'required', Rule::enum(EscopoRegraRateio::class)],
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
            'caixa_id' => ['nullable', 'integer', 'exists:caixas,id'],
            'vigencia_inicio' => [$regra ? 'nullable' : 'required', 'date'],
            'itens' => ['required', 'array', 'min:1'],
            'itens.*.usuario_id' => ['nullable', 'integer', 'exists:users,id'],
            'itens.*.contato_id' => ['nullable', 'integer', 'exists:contatos,id'],
            'itens.*.percentual' => ['nullable', 'string', 'max:10'],
            'itens.*.responsavel' => ['nullable', 'boolean'],
            'itens.*.piso_mensal' => ['nullable', 'string', 'max:20'],
            'itens.*.caixa_piso_id' => ['nullable', 'integer', 'exists:caixas,id'],
        ]);

        $itens = collect($dados['itens'])
            ->filter(fn (array $item): bool => filled($item['percentual'] ?? null) && (filled($item['usuario_id'] ?? null) || filled($item['contato_id'] ?? null) || ! empty($item['responsavel'])))
            ->map(fn (array $item): array => [
                'beneficiario_tipo' => ! empty($item['responsavel']) ? TipoBeneficiario::Responsavel : (filled($item['usuario_id'] ?? null) ? TipoBeneficiario::Usuario : TipoBeneficiario::Contato),
                'beneficiario_id' => ! empty($item['responsavel']) ? null : (int) ($item['usuario_id'] ?: $item['contato_id']),
                'percentual' => str_replace(',', '.', (string) $item['percentual']),
                'piso_mensal' => filled($item['piso_mensal'] ?? null) ? Dinheiro::paraDecimal($item['piso_mensal']) : null,
                'caixa_piso_id' => filled($item['caixa_piso_id'] ?? null) ? (int) $item['caixa_piso_id'] : null,
            ])
            ->values()
            ->all();

        try {
            if ($regra) {
                $regras->atualizar($regra, [
                    'nome' => $dados['nome'] ?? $regra->nome,
                    'escopo' => $dados['escopo'] ?? $regra->escopo,
                    'area_id' => $dados['area_id'] ?? null,
                    'caixa_id' => $dados['caixa_id'] ?? null,
                    'excluir_salarios' => $request->boolean('excluir_salarios'),
                    'vigencia_inicio' => $dados['vigencia_inicio'] ?? $regra->vigencia_inicio,
                ], $itens, $request->user());
            } else {
                $regra = $regras->criar([
                    'nome' => $dados['nome'],
                    'escopo' => $dados['escopo'],
                    'area_id' => $dados['area_id'] ?? null,
                    'caixa_id' => $dados['caixa_id'] ?? null,
                    'excluir_salarios' => $request->boolean('excluir_salarios'),
                    'vigencia_inicio' => $dados['vigencia_inicio'],
                    'ativo' => true,
                ], $itens, $request->user());
            }
        } catch (RateioInvalidoException $erro) {
            throw ValidationException::withMessages(['itens' => $erro->getMessage()]);
        }

        return redirect()->route('configuracoes.financeiro.index')->with('status', "Regra \"{$regra->nome}\" salva. Lançamentos já congelados não mudam.");
    }

    // ---------------------------------------------------------------- Livro Caixa

    /**
     * Livro caixa: todos os lançamentos, em ordem de data, com busca por qualquer campo relevante
     * (texto, nome e CPF/CNPJ do contato, número CNJ, pasta, valor e datas).
     */
    public function livroCaixa(Request $request): View|Response|StreamedResponse|BinaryFileResponse
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date', 'after_or_equal:de'],
            'tipo' => ['nullable', 'in:receita,despesa'],
            'situacao' => ['nullable', 'in:'.collect(SituacaoLancamento::cases())->pluck('value')->implode(',')],
            'por_pagina' => ['nullable', 'in:10,25,50,100'],
            'formato' => ['nullable', 'in:'.implode(',', Exportacao::FORMATOS)],
        ]);

        $termo = trim((string) ($filtros['q'] ?? ''));
        $digitos = preg_replace('/\D/', '', $termo) ?? '';
        $like = '%'.addcslashes($termo, '%_\\').'%';
        $data = $this->dataDoTermo($termo);
        $valor = is_numeric(str_replace(',', '.', $termo)) ? (float) str_replace(',', '.', $termo) : null;

        $dataDoLancamento = 'coalesce(data_pagamento, data_vencimento, data_competencia)';

        $consulta = Lancamento::query()
            ->with(['contato:id,nome,cpf_cnpj', 'processo:id,numero_cnj,codigo_pasta,objeto'])
            ->when(filled($filtros['tipo'] ?? null), fn (Builder $c) => $c->where('tipo', $filtros['tipo']))
            ->when(filled($filtros['situacao'] ?? null), fn (Builder $c) => $c->where('situacao', $filtros['situacao']))
            ->when(filled($filtros['de'] ?? null), fn (Builder $c) => $c->whereRaw("{$dataDoLancamento} >= ?", [$filtros['de']]))
            ->when(filled($filtros['ate'] ?? null), fn (Builder $c) => $c->whereRaw("{$dataDoLancamento} <= ?", [$filtros['ate']]))
            ->when(mb_strlen($termo) >= 2, fn (Builder $c) => $c->where(function (Builder $busca) use ($termo, $like, $digitos, $data, $valor): void {
                $busca->where('descricao', 'like', $like)
                    ->orWhere('categoria', 'like', $like)
                    ->orWhereHas('contato', fn (Builder $contato) => $contato->where(fn (Builder $nome) => $nome->pesquisar($termo)
                        ->when(strlen($digitos) >= 3, fn (Builder $documento) => $documento->orWhere('cpf_cnpj', 'like', '%'.$digitos.'%'))))
                    ->orWhereHas('processo', fn (Builder $processo) => $processo->where('numero_cnj', 'like', '%'.($digitos ?: $termo).'%')
                        ->orWhere('codigo_pasta', 'like', $like)
                        ->orWhere('objeto', 'like', $like));

                if ($data !== null) {
                    $busca->orWhereDate('data_pagamento', $data)->orWhereDate('data_vencimento', $data)->orWhereDate('data_competencia', $data);
                }

                if ($valor !== null) {
                    $busca->orWhere('valor', $valor);
                }
            }));

        $consulta = OrdenarLista::aplicar($consulta, $request, [
            'data' => $dataDoLancamento,
            'descricao' => 'lancamentos.descricao',
            'contato' => '(select contatos.nome from contatos where contatos.id = lancamentos.contato_id)',
            'situacao' => 'lancamentos.situacao',
            'entrada' => "case when lancamentos.tipo = 'receita' then lancamentos.valor else 0 end",
            'saida' => "case when lancamentos.tipo = 'despesa' then lancamentos.valor else 0 end",
        ], 'data');

        $pagos = (clone $consulta)->where('situacao', SituacaoLancamento::Pago);

        // Exportação com os mesmos filtros e a mesma ordem, sem paginação.
        if (Exportacao::formato($request) !== null) {
            $linhas = $consulta->get()->map(fn (Lancamento $lancamento): array => [
                ($lancamento->data_pagamento ?? $lancamento->data_vencimento ?? $lancamento->data_competencia)?->format('d/m/Y'),
                $lancamento->descricao,
                $lancamento->tipo->rotulo(),
                $lancamento->contato?->nome,
                $lancamento->contato?->cpfCnpjFormatado(),
                $lancamento->processo?->numeroCnjFormatado() ?? $lancamento->processo?->codigo_pasta,
                $lancamento->situacao->rotulo(),
                (float) $lancamento->valor,
            ])->all();

            return Exportacao::responder(Exportacao::formato($request), 'livro-caixa-'.now()->format('Y-m-d-His'), 'Livro caixa', ['Data', 'Descrição', 'Tipo', 'Contato', 'CPF/CNPJ', 'Processo', 'Situação', 'Valor'], $linhas);
        }

        return view('financeiro.livro-caixa', [
            'lancamentos' => $consulta->paginate((int) ($filtros['por_pagina'] ?? 25))->withQueryString(),
            'filtros' => $filtros,
            'totalReceitas' => (float) (clone $pagos)->where('tipo', TipoLancamento::Receita)->sum('valor'),
            'totalDespesas' => (float) (clone $pagos)->where('tipo', TipoLancamento::Despesa)->sum('valor'),
            'kpis' => $this->indicadoresDoLivroCaixa($consulta),
            'bloqueios' => Gate::allows('administrar-financeiro')
                ? BloqueioHonorario::query()->ativos()->with(['usuario:id,name', 'processo:id,codigo_publico,numero_cnj,objeto'])->latest()->get()
                : collect(),
        ]);
    }

    /**
     * Data digitada no formato dd/mm/aaaa, para buscar lançamentos naquele dia.
     */
    /**
     * Pago, A pagar e Vencidos, em qualquer combinação. "A pagar" são os previstos ou com pagamento informado
     * ainda no prazo; "Vencidos" são os não pagos com vencimento anterior a hoje, mais os marcados como atrasados.
     *
     * @param  list<string>  $chaves
     */
    private function porSituacaoDePagamento(Builder $consulta, array $chaves): Builder
    {
        $hoje = today()->toDateString();
        $aguardando = [SituacaoLancamento::Previsto->value, SituacaoLancamento::PagamentoInformado->value];

        return $consulta->where(function (Builder $combinado) use ($chaves, $hoje, $aguardando): void {
            foreach ($chaves as $chave) {
                match ($chave) {
                    'pago' => $combinado->orWhere('situacao', SituacaoLancamento::Pago->value),
                    'a_pagar' => $combinado->orWhere(fn (Builder $aPagar) => $aPagar
                        ->whereIn('situacao', $aguardando)
                        ->where(fn (Builder $noPrazo) => $noPrazo->whereNull('data_vencimento')->orWhere('data_vencimento', '>=', $hoje))),
                    'vencido' => $combinado->orWhere(fn (Builder $vencido) => $vencido
                        ->where(fn (Builder $naoPago) => $naoPago->whereIn('situacao', $aguardando)->where('data_vencimento', '<', $hoje))
                        ->orWhere('situacao', SituacaoLancamento::Atrasado->value)),
                    default => null,
                };
            }
        });
    }

    private function dataDoTermo(string $termo): ?string
    {
        if (! preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $termo)) {
            return null;
        }

        $data = Carbon::createFromFormat('d/m/Y', $termo);

        return $data !== false ? $data->format('Y-m-d') : null;
    }

    public function liberarBloqueio(Request $request, BloqueioHonorario $bloqueio, BloqueiosHonorario $bloqueios): RedirectResponse
    {
        $dados = $request->validate(['observacao' => ['nullable', 'string', 'max:500']]);

        return $this->tentar(fn () => $bloqueios->liberar($bloqueio, $request->user(), $dados['observacao'] ?? null), 'Bloqueio liberado.');
    }

    private function tentar(callable $acao, string $mensagem): RedirectResponse
    {
        try {
            $acao();
        } catch (LogicException $erro) {
            return back()->withErrors(['financeiro' => $erro->getMessage()]);
        } catch (AuthorizationException $erro) {
            abort(403, $erro->getMessage());
        }

        return back()->with('status', $mensagem);
    }

    /**
     * Indicadores do livro caixa, seguindo os filtros da busca: faturamento do escritório e de cada caixa, e saldo do caixa de impostos.
     *
     * @return array<string, float>
     */
    private function indicadoresDoLivroCaixa(Builder $consulta): array
    {
        $ativos = fn () => (clone $consulta)->reorder()->where('situacao', '!=', SituacaoLancamento::Cancelado);
        $caixasComNome = fn (string $palavra) => Caixa::query()->where('nome', 'like', '%'.$palavra.'%')->pluck('id');
        $faturamentoDo = fn (string $palavra): float => (float) $ativos()
            ->whereIn('caixa_id', $caixasComNome($palavra))
            ->where('tipo', TipoLancamento::Receita)
            ->sum('valor');

        $entradas = (float) $ativos()->whereIn('caixa_id', $caixasComNome('Impostos'))->where('tipo', TipoLancamento::Receita)->sum('valor_pago');
        $saidas = (float) $ativos()->whereIn('caixa_id', $caixasComNome('Impostos'))->where('tipo', TipoLancamento::Despesa)->sum('valor_pago');

        return [
            'faturamento_total' => (float) $ativos()->where('tipo', TipoLancamento::Receita)->sum('valor'),
            'faturamento_djuric' => $faturamentoDo('Djuric'),
            'faturamento_criminal' => $faturamentoDo('Criminal'),
            'saldo_impostos' => $entradas - $saidas,
        ];
    }

    /**
     * Faturamento de honorários do mês atual: total do escritório e por caixa Djuric Advocacia e Criminal.
     *
     * @return array<string, float>
     */
    private function kpisDeHonorariosDoMes(): array
    {
        $inicio = now()->startOfMonth();
        $fim = now()->endOfMonth();
        $base = fn () => Lancamento::query()
            ->where('honorario', true)
            ->where('tipo', TipoLancamento::Receita)
            ->where('situacao', '!=', SituacaoLancamento::Cancelado)
            ->whereBetween('data_competencia', [$inicio, $fim]);
        $do = fn (string $palavra): float => (float) $base()
            ->whereIn('caixa_id', Caixa::query()->where('nome', 'like', '%'.$palavra.'%')->pluck('id'))
            ->sum('valor');

        return [
            'total' => (float) $base()->sum('valor'),
            'djuric' => $do('Djuric'),
            'criminal' => $do('Criminal'),
        ];
    }

    /**
     * Acerto do mês do usuário em cada regra em que ele está: dia 10, dia 15 e último dia.
     *
     * @return Collection<int, array{data: string, descricao: string, valor: float}>
     */
    private function acertoDoUsuario(User $usuario, Carbon $mes): Collection
    {
        return RegraRateio::query()
            ->whereHas('itens', fn (Builder $item) => $item->where('beneficiario_tipo', TipoBeneficiario::Usuario)->where('beneficiario_id', $usuario->id))
            ->get()
            ->flatMap(fn (RegraRateio $regra) => app(AcertoMensalHonorarios::class)->calcular($regra, $mes))
            ->where('beneficiario_id', $usuario->id)
            ->map(fn (array $linha): array => ['data' => $linha['data'], 'descricao' => $linha['descricao'], 'valor' => $linha['valor']])
            ->values();
    }

    /**
     * Valor a pagar de honorários por usuário, só dos que têm algo a receber.
     *
     * @return Collection<int, array{nome: string, valor: float}>
     */
    private function aPagarPorUsuario(): Collection
    {
        return LancamentoRateio::query()
            ->whereIn('lancamento_id', Lancamento::query()->select('id'))
            ->where('beneficiario_tipo', TipoBeneficiario::Usuario)
            ->whereIn('situacao', [SituacaoRateio::Previsto, SituacaoRateio::Liberado])
            ->get(['beneficiario_id', 'valor_aplicado'])
            ->groupBy('beneficiario_id')
            ->map(fn (Collection $linhas, $id): array => [
                'nome' => (string) User::query()->whereKey($id)->value('name'),
                'valor' => (float) $linhas->sum('valor_aplicado'),
            ])
            ->filter(fn (array $linha): bool => $linha['valor'] > 0)
            ->sortByDesc('valor')
            ->values();
    }

    /**
     * Honorários do próprio usuário, com as partes de rateio em que está incluído, por mês, ano ou data.
     */
    public function meusPagamentos(Request $request): View
    {
        $filtros = $request->validate([
            'data' => ['nullable', 'date'],
            'mes' => ['nullable', 'integer', 'between:1,12'],
            'ano' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $usuario = $request->user();

        $consulta = LancamentoRateio::query()
            ->with('lancamento:id,descricao,data_competencia,valor,situacao,categoria')
            ->where('beneficiario_tipo', TipoBeneficiario::Usuario)
            ->where('beneficiario_id', $usuario->id)
            ->whereHas('lancamento', function (Builder $lancamento) use ($filtros): void {
                if (filled($filtros['data'] ?? null)) {
                    $lancamento->whereDate('data_competencia', $filtros['data']);

                    return;
                }

                $ano = (int) ($filtros['ano'] ?? now()->year);
                $lancamento->whereYear('data_competencia', $ano);

                if (filled($filtros['mes'] ?? null)) {
                    $lancamento->whereMonth('data_competencia', (int) $filtros['mes']);
                }
            });

        $linhas = (clone $consulta)->get(['id', 'lancamento_id', 'valor_aplicado', 'situacao']);
        $pago = (float) $linhas->where('situacao', SituacaoRateio::Pago)->sum('valor_aplicado');
        $aPagar = (float) $linhas->whereIn('situacao', [SituacaoRateio::Previsto, SituacaoRateio::Liberado])->sum('valor_aplicado');

        $referencia = Carbon::create((int) ($filtros['ano'] ?? now()->year), (int) ($filtros['mes'] ?? now()->month), 1);

        return view('financeiro.meus-pagamentos', [
            'previsao' => $this->acertoDoUsuario($usuario, $referencia),
            'referencia' => $referencia,
            'filtros' => $filtros,
            'linhas' => $consulta->latest('id')->paginate(50)->withQueryString(),
            'pago' => $pago,
            'aPagar' => $aPagar,
        ]);
    }
}

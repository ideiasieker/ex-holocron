<?php

namespace App\Http\Controllers;

use App\Enums\EscopoRegraRateio;
use App\Enums\SituacaoLancamento;
use App\Enums\TipoBeneficiario;
use App\Enums\TipoLancamento;
use App\Exceptions\RateioInvalidoException;
use App\Models\Area;
use App\Models\BloqueioHonorario;
use App\Models\Contato;
use App\Models\Lancamento;
use App\Models\LancamentoRateio;
use App\Models\RegraRateio;
use App\Models\User;
use App\Services\BloqueiosHonorario;
use App\Services\Financeiro;
use App\Services\RegrasRateio;
use App\Support\Dinheiro;
use App\Support\Periodo;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use LogicException;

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

    public function lancamentos(Request $request): View
    {
        $filtros = $request->validate([
            'modo' => ['nullable', 'in:lista,dia,semana,mes,ano'],
            'data' => ['nullable', 'date'],
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date', 'after_or_equal:de'],
            'tipo' => ['nullable', Rule::enum(TipoLancamento::class)],
            'situacao' => ['nullable', Rule::enum(SituacaoLancamento::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $modo = $filtros['modo'] ?? 'mes';
        $periodo = Periodo::calcular($modo, Carbon::parse($filtros['data'] ?? today())->startOfDay(), $filtros['de'] ?? null, $filtros['ate'] ?? null);

        if ($modo === 'mes') {
            // No financeiro, o mês é o mês de competência, sem as bordas da semana.
            $referencia = Carbon::parse($filtros['data'] ?? today());
            $periodo['de'] = $referencia->copy()->startOfMonth();
            $periodo['ate'] = $referencia->copy()->endOfMonth()->startOfDay();
        }

        $lancamentos = Lancamento::query()
            ->with(['processo:id,codigo_publico,numero_cnj,objeto', 'contato:id,codigo_publico,nome'])
            ->whereBetween('data_competencia', [$periodo['de']->copy()->startOfDay(), $periodo['ate']->copy()->endOfDay()])
            ->when($filtros['tipo'] ?? null, fn ($consulta, $tipo) => $consulta->where('tipo', $tipo))
            ->when($filtros['situacao'] ?? null, fn ($consulta, $situacao) => $consulta->where('situacao', $situacao))
            ->when(mb_strlen(trim($filtros['q'] ?? '')) >= 2, fn ($consulta) => $consulta->where('descricao', 'like', '%'.trim($filtros['q']).'%'))
            ->orderByDesc('data_competencia')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        $totais = Lancamento::query()
            ->whereBetween('data_competencia', [$periodo['de']->copy()->startOfDay(), $periodo['ate']->copy()->endOfDay()])
            ->where('situacao', '!=', SituacaoLancamento::Cancelado)
            ->selectRaw('tipo, sum(valor) as total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo');

        return view('financeiro.lancamentos', [
            'lancamentos' => $lancamentos,
            'periodo' => $periodo,
            'modo' => $modo,
            'receitas' => (float) ($totais[TipoLancamento::Receita->value] ?? 0),
            'despesas' => (float) ($totais[TipoLancamento::Despesa->value] ?? 0),
        ]);
    }

    public function novo(): View
    {
        Gate::authorize('financeiro.criar');

        return view('financeiro.lancamento-form', [
            'areas' => Area::query()->orderBy('nome')->get(['id', 'nome']),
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
            'caso_id' => ['nullable', 'integer', 'exists:casos,id'],
            'contato_id' => ['nullable', 'integer', 'exists:contatos,id'],
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
            'regra_rateio_id' => ['nullable', 'integer', 'exists:regras_rateio,id'],
            'parcelas' => ['nullable', 'integer', 'min:1', 'max:24'],
        ]);

        $valor = Dinheiro::paraDecimal($dados['valor']);

        if ($valor === null || (float) $valor <= 0) {
            throw ValidationException::withMessages(['valor' => 'Informe um valor maior que zero.']);
        }

        if (! Gate::allows('administrar-financeiro')) {
            unset($dados['regra_rateio_id']);
        }

        $parcelas = (int) ($dados['parcelas'] ?? 1);
        unset($dados['parcelas'], $dados['valor']);
        $dados['honorario'] = $request->boolean('honorario') && $dados['tipo'] === TipoLancamento::Receita->value;
        $dados = array_filter($dados, fn ($campo): bool => $campo !== null && $campo !== '');

        if ($parcelas > 1) {
            // Parcelas iguais em centavos; a diferença fica na última.
            $centavos = (int) round(((float) $valor) * 100);
            $parte = intdiv($centavos, $parcelas);
            $valores = array_fill(0, $parcelas, $parte / 100);
            $valores[$parcelas - 1] = ($centavos - $parte * ($parcelas - 1)) / 100;

            $lancamento = $this->financeiro->lancarParcelas($dados, $valores, Carbon::parse($dados['data_vencimento'] ?? $dados['data_competencia']), $request->user())->first();
        } else {
            $lancamento = $this->financeiro->lancar([...$dados, 'valor' => $valor], $request->user());
        }

        return redirect()->route('financeiro.lancamentos.show', $lancamento)->with('status', $parcelas > 1 ? "Lançado em {$parcelas} parcelas." : 'Lançamento criado.');
    }

    public function show(Request $request, Lancamento $lancamento): View
    {
        $lancamento->load(['processo', 'caso', 'contato', 'regraRateio', 'rateio.valorRetido']);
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

    public function pagar(Request $request, Lancamento $lancamento): RedirectResponse
    {
        $dados = $request->validate(['data_pagamento' => ['nullable', 'date', 'before_or_equal:today']]);

        return $this->tentar(fn () => $this->financeiro->registrarPagamento($lancamento, $request->user(), isset($dados['data_pagamento']) ? Carbon::parse($dados['data_pagamento']) : null), 'Baixa registrada.');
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

        $minhas = LancamentoRateio::query()
            ->with('lancamento:id,codigo_publico,descricao,data_competencia,situacao')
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
        ]);
    }

    public function novaRegra(?RegraRateio $regra = null): View
    {
        Gate::authorize('gerir-regras-rateio');

        return view('financeiro.regra-form', [
            'regra' => $regra?->load('itens'),
            'areas' => Area::query()->orderBy('nome')->get(['id', 'nome']),
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function editarRegra(RegraRateio $regra): View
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
            'vigencia_inicio' => [$regra ? 'nullable' : 'required', 'date'],
            'itens' => ['required', 'array', 'min:1'],
            'itens.*.usuario_id' => ['nullable', 'integer', 'exists:users,id'],
            'itens.*.contato_id' => ['nullable', 'integer', 'exists:contatos,id'],
            'itens.*.percentual' => ['nullable', 'string', 'max:10'],
            'itens.*.papel' => ['nullable', 'string', 'max:40'],
        ]);

        $itens = collect($dados['itens'])
            ->filter(fn (array $item): bool => filled($item['percentual'] ?? null) && (filled($item['usuario_id'] ?? null) || filled($item['contato_id'] ?? null)))
            ->map(fn (array $item): array => [
                'beneficiario_tipo' => filled($item['usuario_id'] ?? null) ? TipoBeneficiario::Usuario : TipoBeneficiario::Contato,
                'beneficiario_id' => (int) ($item['usuario_id'] ?: $item['contato_id']),
                'percentual' => str_replace(',', '.', (string) $item['percentual']),
                'papel' => $item['papel'] ?? null,
            ])
            ->values()
            ->all();

        try {
            if ($regra) {
                $regras->substituirItens($regra, $itens, $request->user());
            } else {
                $regra = $regras->criar([
                    'nome' => $dados['nome'],
                    'escopo' => $dados['escopo'],
                    'area_id' => $dados['area_id'] ?? null,
                    'vigencia_inicio' => $dados['vigencia_inicio'],
                    'ativo' => true,
                ], $itens, $request->user());
            }
        } catch (RateioInvalidoException $erro) {
            throw ValidationException::withMessages(['itens' => $erro->getMessage()]);
        }

        return redirect()->route('financeiro.honorarios')->with('status', "Regra \"{$regra->nome}\" salva. Lançamentos já congelados não mudam.");
    }

    // ---------------------------------------------------------------- Livro Caixa

    public function livroCaixa(Request $request): View
    {
        $filtros = $request->validate(['data' => ['nullable', 'date']]);
        $mes = Carbon::parse($filtros['data'] ?? today())->startOfMonth();

        $anterior = Lancamento::query()
            ->where('situacao', SituacaoLancamento::Pago)
            ->where('data_pagamento', '<', $mes->toDateString())
            ->selectRaw("sum(case when tipo = 'receita' then valor else -valor end) as saldo")
            ->value('saldo');

        $movimentos = Lancamento::query()
            ->with('contato:id,nome')
            ->where('situacao', SituacaoLancamento::Pago)
            ->whereBetween('data_pagamento', [$mes->copy()->startOfDay(), $mes->copy()->endOfMonth()->endOfDay()])
            ->orderBy('data_pagamento')
            ->orderBy('id')
            ->get();

        return view('financeiro.livro-caixa', [
            'mes' => $mes,
            'saldoAnterior' => (float) $anterior,
            'movimentos' => $movimentos,
            'bloqueios' => Gate::allows('administrar-financeiro')
                ? BloqueioHonorario::query()->ativos()->with(['usuario:id,name', 'processo:id,codigo_publico,numero_cnj,objeto'])->latest()->get()
                : collect(),
        ]);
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
}

<?php

namespace App\Services;

use App\Enums\OrigemLancamento;
use App\Enums\Perfil;
use App\Enums\SituacaoLancamento;
use App\Enums\SituacaoRateio;
use App\Enums\TipoBeneficiario;
use App\Models\BloqueioHonorario;
use App\Models\CategoriaLancamento;
use App\Models\Lancamento;
use App\Models\LancamentoRateio;
use App\Models\Processo;
use App\Models\RegraRateio;
use App\Models\RegraRateioItem;
use App\Models\TransferenciaCaixa;
use App\Models\User;
use App\Support\Avisos;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use LogicException;

/**
 * Lançamentos e rateio (D07, D11 a D25; núcleo D-112 a D-119).
 *
 * - O lançamento herda a regra de rateio do processo ou do caso. Sem
 *   vínculo, o administrador escolhe a regra no próprio lançamento.
 * - Honorário é dividido pela regra e o resultado é congelado
 *   (lancamento_rateio). Mudar a regra só afeta lançamentos futuros.
 * - Honorário sem regra não é pago (D19).
 * - Lançamento feito por quem não é administrador avisa o administrador
 *   (D-115). Pagamento informado aguarda aprovação dele (D-114).
 * - A parte do beneficiário fica retida só nos honorários do processo ou caso
 *   em que ele tem tarefa ou prazo atrasado (D20, D22, D46).
 * - Reenvio da mesma chave de idempotência devolve o lançamento existente.
 */
class Financeiro
{
    /**
     * @param  array<string, mixed>  $dados
     */
    public function lancar(array $dados, User $autor): Lancamento
    {
        if (! empty($dados['idempotency_key'])) {
            $existente = Lancamento::withTrashed()->where('idempotency_key', $dados['idempotency_key'])->first();

            if ($existente !== null) {
                return $existente;
            }
        }

        return DB::transaction(function () use ($dados, $autor): Lancamento {
            $lancamento = Lancamento::create([
                'origem' => OrigemLancamento::Manual,
                'situacao' => SituacaoLancamento::Previsto,
                ...$dados,
                'regra_rateio_id' => $dados['regra_rateio_id'] ?? $this->regraDoVinculo($dados),
                'criado_por' => $autor->id,
            ]);

            // Retenções vigentes (todos os caixas, exceto salários): transferência automática e aprovada.
            // Vêm antes do rateio: a retenção é hierarquicamente superior, e o rateio incide sobre o líquido.
            app(RegrasRetencao::class)->aplicar($lancamento);

            if ($lancamento->exigeRateio() && $lancamento->regra_rateio_id !== null) {
                $this->congelarRateio($lancamento);
            }

            if ($autor->perfil !== Perfil::Administrador) {
                Avisos::paraAdministradores(
                    'lancamento_por_usuario',
                    'Novo lançamento financeiro',
                    "{$autor->name} lançou \"{$lancamento->descricao}\" no valor de ".Avisos::dinheiro($lancamento->valor).'.',
                    ['lancamento_id' => $lancamento->id],
                );
            }

            return $lancamento;
        });
    }

    /**
     * Honorário parcelado: uma parcela por mês, no mesmo grupo (núcleo D-119).
     *
     * @param  array<string, mixed>  $dados
     * @param  list<float|int|string>  $valores
     * @return Collection<int, Lancamento>
     */
    public function lancarParcelas(array $dados, array $valores, CarbonInterface $primeiroVencimento, User $autor, ?array $datas = null): Collection
    {
        $grupo = (string) str()->uuid();
        $total = count($valores);

        return DB::transaction(fn (): Collection => collect($valores)->values()->map(
            fn (float|int|string $valor, int $indice): Lancamento => $this->lancar([
                ...$dados,
                'valor' => $valor,
                'data_vencimento' => $datas[$indice] ?? $primeiroVencimento->copy()->addMonthsNoOverflow($indice)->toDateString(),
                'grupo_parcelamento' => $grupo,
                'parcela' => $indice + 1,
                'total_parcelas' => $total,
            ], $autor),
        ));
    }

    /**
     * O administrador escolhe a regra de rateio (D17, D18). No caso ou no
     * processo, a regra vale para os honorários dele ainda sem regra.
     */
    public function selecionarRegra(Processo|Lancamento $alvo, RegraRateio $regra, User $administrador): void
    {
        $this->exigirAdministrador($administrador, 'escolhe a regra de rateio (D17)');

        DB::transaction(function () use ($alvo, $regra): void {
            if ($alvo instanceof Lancamento) {
                $this->aplicarRegra($alvo, $regra);

                return;
            }

            $alvo->update(['regra_rateio_id' => $regra->id]);

            Lancamento::query()
                ->where('processo_id', $alvo->id)
                ->whereNull('regra_rateio_id')
                ->get()
                ->each(fn (Lancamento $lancamento) => $this->aplicarRegra($lancamento, $regra));
        });
    }

    /**
     * Quem não é administrador informa o pagamento; o administrador aprova (D-114).
     */
    public function informarPagamento(Lancamento $lancamento, User $usuario): Lancamento
    {
        $lancamento->update([
            'situacao' => SituacaoLancamento::PagamentoInformado,
            'pagamento_informado_por' => $usuario->id,
            'pagamento_informado_em' => now(),
        ]);

        Avisos::paraAdministradores(
            'pagamento_informado',
            'Pagamento informado para aprovação',
            "{$usuario->name} informou o pagamento de \"{$lancamento->descricao}\" (".Avisos::dinheiro($lancamento->valor).'). Aprove para dar baixa.',
            ['lancamento_id' => $lancamento->id],
        );

        return $lancamento;
    }

    /**
     * Baixa do pagamento, pelo administrador. Honorário sem regra de rateio
     * não é pago (D19).
     */
    /**
     * Baixa do pagamento. Sem valor, quita o saldo inteiro. Com valor, registra uma baixa parcial:
     * o lançamento só fica pago quando o valor pago chega ao total.
     */
    public function registrarPagamento(Lancamento $lancamento, User $administrador, ?CarbonInterface $data = null, ?float $valor = null, ?int $meioPagamentoId = null): Lancamento
    {
        $this->exigirAdministrador($administrador, 'aprova e dá baixa em pagamentos (D-114)');

        if ($lancamento->exigeRateio() && $lancamento->regra_rateio_id === null) {
            throw new LogicException('Pagamento bloqueado: escolha a regra de rateio do processo, do caso ou do lançamento (D19).');
        }

        $saldo = round((float) $lancamento->valor - (float) $lancamento->valor_pago, 2);
        $baixa = $valor ?? $saldo;

        if ($baixa <= 0 || $baixa > $saldo + 0.001) {
            throw new LogicException('O valor da baixa precisa ser maior que zero e não pode passar do saldo ('.number_format($saldo, 2, ',', '.').').');
        }

        $pago = round((float) $lancamento->valor_pago + $baixa, 2);
        $quitado = $pago >= (float) $lancamento->valor - 0.001;

        $lancamento->update([
            'valor_pago' => $pago,
            'situacao' => $quitado ? SituacaoLancamento::Pago : $lancamento->situacao,
            'data_pagamento' => ($data ?? today())->toDateString(),
            'meio_pagamento_id' => $meioPagamentoId ?? $lancamento->meio_pagamento_id,
            'pagamento_aprovado_por' => $administrador->id,
            'pagamento_aprovado_em' => now(),
        ]);

        return $lancamento;
    }

    /**
     * Pagamento do honorário ao beneficiário. Parte retida só é paga depois
     * da liberação (D22).
     */
    public function pagarHonorario(LancamentoRateio $linha, User $administrador): LancamentoRateio
    {
        $this->exigirAdministrador($administrador, 'paga honorários');

        if (! in_array($linha->situacao, [SituacaoRateio::Previsto, SituacaoRateio::Liberado, SituacaoRateio::Retido], true)) {
            throw new LogicException("Honorário {$linha->situacao->rotulo()} não pode ser pago.");
        }

        if ($linha->lancamento->situacao !== SituacaoLancamento::Pago) {
            throw new LogicException('O lançamento ainda não foi recebido.');
        }

        DB::transaction(function () use ($linha): void {
            $linha->update(['situacao' => SituacaoRateio::Pago, 'pago_em' => now()]);
            $linha->valorRetido?->update(['pago_em' => now()]);
        });

        return $linha;
    }

    /**
     * Painel do administrador (D25): por usuário, total devido em honorários
     * (previsto, retido e liberado, ainda não pago) e situação de bloqueio.
     *
     * @return Collection<int, array{usuario: User, previsto: string, retido: string, liberado: string, total_devido: string, bloqueado: bool}>
     */
    public function painelHonorarios(): Collection
    {
        $totais = LancamentoRateio::query()
            ->whereIn('lancamento_id', Lancamento::query()->select('id'))
            ->where('beneficiario_tipo', TipoBeneficiario::Usuario)
            ->whereIn('situacao', [SituacaoRateio::Previsto, SituacaoRateio::Retido, SituacaoRateio::Liberado])
            ->selectRaw('beneficiario_id, situacao, sum(valor_aplicado) as total')
            ->groupBy('beneficiario_id', 'situacao')
            ->toBase()
            ->get()
            ->groupBy('beneficiario_id');

        $bloqueados = BloqueioHonorario::query()->ativos()->distinct()->pluck('usuario_id')->all();

        return User::query()->whereIn('id', $totais->keys())->orderBy('name')->get()->map(function (User $usuario) use ($totais, $bloqueados): array {
            $linhas = $totais[$usuario->id]->pluck('total', 'situacao');
            $valor = fn (SituacaoRateio $situacao): string => number_format((float) ($linhas[$situacao->value] ?? 0), 2, '.', '');

            return [
                'usuario' => $usuario,
                'previsto' => $valor(SituacaoRateio::Previsto),
                'retido' => $valor(SituacaoRateio::Retido),
                'liberado' => $valor(SituacaoRateio::Liberado),
                'total_devido' => number_format((float) $linhas->sum(), 2, '.', ''),
                'bloqueado' => in_array($usuario->id, $bloqueados, true),
            ];
        });
    }

    /**
     * Divide o honorário pela regra e congela o resultado (D07). Cada parte é
     * arredondada para baixo, em centavos; o que sobra vai para o beneficiário
     * com a menor porcentagem (usuário ou contato; no empate, o primeiro da
     * regra), e a soma bate com o valor (D52).
     */
    /**
     * O lançamento é de salário quando a categoria dele está marcada como salário na lista de categorias.
     */
    private function ehSalario(Lancamento $lancamento): bool
    {
        return filled($lancamento->categoria)
            && CategoriaLancamento::query()->where('nome', $lancamento->categoria)->where('eh_salario', true)->exists();
    }

    public function congelarRateio(Lancamento $lancamento): void
    {
        if (! $lancamento->exigeRateio() || $lancamento->rateio()->exists()) {
            return;
        }

        $regra = $lancamento->regraRateio()->with('itens')->firstOrFail();

        // Regra que exclui salários: o pagamento de salário fica fora da base de cálculo.
        if ($regra->excluir_salarios && $this->ehSalario($lancamento)) {
            return;
        }

        // Base do rateio: o valor recebido (já sem taxas bancárias e de crédito; a taxa não é cobrada do cliente).
        // Sem valor recebido informado, vale o valor cobrado. Descontam-se também as retenções (retenção é superior ao rateio).
        $base = (float) ($lancamento->valor_recebido ?? $lancamento->valor);
        $retido = (float) TransferenciaCaixa::query()->where('lancamento_retencao_id', $lancamento->id)->sum('valor');
        $totalCentavos = (int) round(($base - $retido) * 100);
        $agora = now();

        $partes = $regra->itens->mapWithKeys(fn ($item): array => [
            $item->id => (int) floor($totalCentavos * ((float) $item->percentual) / 100),
        ])->all();

        $menorPercentual = $regra->itens->sortBy([['percentual', 'asc'], ['id', 'asc']])->first();
        $partes[$menorPercentual->id] += $totalCentavos - array_sum($partes);

        foreach ($regra->itens as $item) {
            $centavos = $partes[$item->id];

            if ($item->beneficiario_tipo === TipoBeneficiario::Responsavel) {
                $this->congelarParteDoResponsavel($lancamento, $regra, $item, $centavos, $agora);

                continue;
            }

            $lancamento->rateio()->create([
                'regra_rateio_id' => $regra->id,
                'beneficiario_tipo' => $item->beneficiario_tipo,
                'beneficiario_id' => $item->beneficiario_id,
                'percentual_aplicado' => $item->percentual,
                'valor_aplicado' => number_format($centavos / 100, 2, '.', ''),
                'situacao' => SituacaoRateio::Previsto,
                'congelado_em' => $agora,
            ]);
        }
    }

    /**
     * Parte "Responsável do processo" (etapa 24): divide igualmente entre os responsáveis do processo
     * do lançamento (a diferença de centavos vai para o primeiro). Sem responsável, a parte fica
     * pendente com beneficiário vazio e o administrador é avisado.
     */
    private function congelarParteDoResponsavel(Lancamento $lancamento, RegraRateio $regra, RegraRateioItem $item, int $centavos, CarbonInterface $agora): void
    {
        $responsaveis = $lancamento->processo?->responsaveis->values() ?? collect();

        if ($responsaveis->isEmpty()) {
            $lancamento->rateio()->create([
                'regra_rateio_id' => $regra->id,
                'beneficiario_tipo' => TipoBeneficiario::Responsavel,
                'beneficiario_id' => null,
                'percentual_aplicado' => $item->percentual,
                'valor_aplicado' => number_format($centavos / 100, 2, '.', ''),
                'situacao' => SituacaoRateio::Previsto,
                'congelado_em' => $agora,
            ]);

            Avisos::paraAdministradores(
                'rateio_sem_responsavel',
                'Rateio sem responsável',
                "O lançamento \"{$lancamento->descricao}\" não tem responsável no processo. A parte de {$item->percentual}% ficou pendente até alguém ser definido.",
                ['lancamento_id' => $lancamento->id],
            );

            return;
        }

        $quantidade = $responsaveis->count();
        $base = intdiv($centavos, $quantidade);
        $resto = $centavos - ($base * $quantidade);

        foreach ($responsaveis as $indice => $responsavel) {
            $lancamento->rateio()->create([
                'regra_rateio_id' => $regra->id,
                'beneficiario_tipo' => TipoBeneficiario::Usuario,
                'beneficiario_id' => $responsavel->id,
                'percentual_aplicado' => round((float) $item->percentual / $quantidade, 2),
                'valor_aplicado' => number_format(($base + ($indice === 0 ? $resto : 0)) / 100, 2, '.', ''),
                'situacao' => SituacaoRateio::Previsto,
                'congelado_em' => $agora,
            ]);
        }
    }

    private function aplicarRegra(Lancamento $lancamento, RegraRateio $regra): void
    {
        if ($lancamento->rateio()->exists()) {
            throw new LogicException('Este lançamento já tem rateio congelado; a regra não muda (D07).');
        }

        $lancamento->update(['regra_rateio_id' => $regra->id]);
        $this->congelarRateio($lancamento);
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function regraDoVinculo(array $dados): ?int
    {
        if (! empty($dados['processo_id'])) {
            return Processo::query()->whereKey($dados['processo_id'])->value('regra_rateio_id');
        }

        return null;
    }

    /**
     * @throws AuthorizationException
     */
    private function exigirAdministrador(User $usuario, string $acao): void
    {
        if (Gate::forUser($usuario)->denies('administrar-financeiro')) {
            throw new AuthorizationException("Só Administrador, Advogado Principal ou Financeiro {$acao} (D51).");
        }
    }
}

<?php

namespace App\Services;

use App\Enums\SituacaoLancamento;
use App\Enums\TipoBeneficiario;
use App\Enums\TipoLancamento;
use App\Models\Lancamento;
use App\Models\LancamentoRateio;
use App\Models\RegraRateioItem;
use App\Models\User;
use App\Support\DatasPagamento;
use Carbon\CarbonInterface;

/**
 * Garantia de honorário mínimo mensal por usuário (pedido de 05/11/2026).
 * Ao fechar o mês, se o rateio do usuário ficou abaixo do piso, a diferença sai como despesa
 * no caixa escolhido na regra, com data de pagamento no dia do salário do mês seguinte.
 */
class GarantiaMensalRateio
{
    public function __construct(private Financeiro $financeiro) {}

    /**
     * @return int quantidade de diferenças lançadas
     */
    public function fechar(CarbonInterface $mes, User $autor): int
    {
        $inicio = $mes->copy()->startOfMonth();
        $fim = $mes->copy()->endOfMonth();
        $lancados = 0;

        RegraRateioItem::query()
            ->with('regra:id,nome')
            ->whereNotNull('piso_mensal')
            ->whereNotNull('caixa_piso_id')
            ->where('beneficiario_tipo', TipoBeneficiario::Usuario)
            ->get()
            ->each(function (RegraRateioItem $item) use ($inicio, $fim, $mes, $autor, &$lancados): void {
                $recebido = (float) LancamentoRateio::query()
                    ->where('regra_rateio_id', $item->regra_rateio_id)
                    ->where('beneficiario_tipo', TipoBeneficiario::Usuario)
                    ->where('beneficiario_id', $item->beneficiario_id)
                    ->whereHas('lancamento', fn ($lancamento) => $lancamento
                        ->whereBetween('data_competencia', [$inicio, $fim])
                        ->where('situacao', '!=', SituacaoLancamento::Cancelado))
                    ->sum('valor_aplicado');

                $diferenca = round((float) $item->piso_mensal - $recebido, 2);

                if ($diferenca <= 0) {
                    return;
                }

                $chave = 'garantia:'.$item->id.':'.$mes->format('Y-m');

                if (Lancamento::withTrashed()->where('idempotency_key', $chave)->exists()) {
                    return;
                }

                $usuario = User::query()->find($item->beneficiario_id);
                $proximoMes = $mes->copy()->addMonthNoOverflow();
                $dia = DatasPagamento::atuais()['salario'];

                $this->financeiro->lancar([
                    'tipo' => TipoLancamento::Despesa,
                    'descricao' => 'Garantia mensal de honorário: '.($usuario?->name ?? 'usuário').' ('.$mes->format('m/Y').')',
                    'categoria' => 'Garantia mensal',
                    'valor' => $diferenca,
                    'data_competencia' => $fim->toDateString(),
                    'data_vencimento' => $proximoMes->copy()->day(min($dia, $proximoMes->daysInMonth))->toDateString(),
                    'caixa_id' => $item->caixa_piso_id,
                    'idempotency_key' => $chave,
                ], $autor);

                $lancados++;
            });

        return $lancados;
    }
}

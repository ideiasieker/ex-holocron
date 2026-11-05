<?php

namespace App\Services;

use App\Enums\SituacaoLancamento;
use App\Enums\TipoBeneficiario;
use App\Models\LancamentoRateio;
use App\Models\RegraRateioItem;
use App\Models\User;
use App\Support\DatasPagamento;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Previsão de pagamento dos honorários de um usuário em um mês (pedido de 05/11/2026).
 * O rateio do mês M é pago no mês seguinte:
 * - com garantia mensal (piso): o piso sai no dia do salário; o que passar do piso sai no último dia;
 * - sem piso: a comissão sai no dia da comissão.
 */
class PrevisaoDePagamentos
{
    /**
     * @return Collection<int, array{data: string, descricao: string, valor: float}>
     */
    public function do(User $usuario, CarbonInterface $mes): Collection
    {
        $inicio = $mes->copy()->startOfMonth();
        $fim = $mes->copy()->endOfMonth();

        $rateado = (float) LancamentoRateio::query()
            ->where('beneficiario_tipo', TipoBeneficiario::Usuario)
            ->where('beneficiario_id', $usuario->id)
            ->whereHas('lancamento', fn ($lancamento) => $lancamento
                ->whereBetween('data_competencia', [$inicio, $fim])
                ->where('situacao', '!=', SituacaoLancamento::Cancelado))
            ->sum('valor_aplicado');

        $piso = (float) RegraRateioItem::query()
            ->where('beneficiario_tipo', TipoBeneficiario::Usuario)
            ->where('beneficiario_id', $usuario->id)
            ->whereNotNull('piso_mensal')
            ->max('piso_mensal');

        $proximo = $mes->copy()->addMonthNoOverflow();
        $datas = DatasPagamento::atuais();

        if ($piso <= 0) {
            return collect($rateado > 0 ? [[
                'data' => $this->dia($proximo, $datas['comissao']),
                'descricao' => 'Comissão',
                'valor' => round($rateado, 2),
            ]] : []);
        }

        $salario = min($piso, $rateado);
        $excedente = max(0, $rateado - $piso);

        return collect([
            ['data' => $this->dia($proximo, $datas['salario']), 'descricao' => 'Salário (garantia mensal)', 'valor' => round($salario, 2)],
            ['data' => $this->dia($proximo, $datas['excedente_comissao']), 'descricao' => 'Excedente de comissões', 'valor' => round($excedente, 2)],
        ])->filter(fn (array $linha): bool => $linha['valor'] > 0)->values();
    }

    /**
     * Dia do mês informado, ou o último dia quando for 'ultimo' ou quando o mês for mais curto.
     */
    private function dia(CarbonInterface $mes, int|string $dia): string
    {
        $ultimo = $mes->copy()->endOfMonth();

        if ($dia === 'ultimo') {
            return $ultimo->toDateString();
        }

        return $mes->copy()->day(min((int) $dia, $ultimo->day))->toDateString();
    }
}

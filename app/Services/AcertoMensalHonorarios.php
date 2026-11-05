<?php

namespace App\Services;

use App\Enums\TipoBeneficiario;
use App\Enums\TipoLancamento;
use App\Models\Contato;
use App\Models\Lancamento;
use App\Models\RegraRateio;
use App\Models\RegraRateioItem;
use App\Models\User;
use App\Support\DatasPagamento;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Acerto mensal dos honorários de uma regra com garantia (pedido de 05/11/2026).
 * - Dia do salário (10): paga o piso de quem tem garantia com o que entrou até esse dia; o caixa
 *   escolhido completa só se faltar.
 * - Dia da comissão (15): divide o que sobrou entre os demais, na proporção dos percentuais.
 * - Último dia: acerto final pelo total recebido no mês, descontando o que cada um já recebeu.
 */
class AcertoMensalHonorarios
{
    /**
     * @return Collection<int, array{data: string, beneficiario: string, valor: float, origem: string, caixa_id: int|null, descricao: string}>
     */
    public function calcular(RegraRateio $regra, CarbonInterface $mes): Collection
    {
        $inicio = Carbon::parse($mes)->startOfMonth();
        $fim = Carbon::parse($mes)->endOfMonth();
        $datas = DatasPagamento::atuais();

        $dia = fn (int|string $numero): Carbon => $numero === 'ultimo'
            ? $fim->copy()
            : $inicio->copy()->day(min((int) $numero, $fim->day));

        $itens = $regra->itens()->get();
        $garantido = $itens->first(fn (RegraRateioItem $item): bool => $item->piso_mensal !== null);

        if ($garantido === null) {
            return collect();
        }

        $outros = $itens->reject(fn (RegraRateioItem $item): bool => $item->id === $garantido->id)->values();
        $pisoValor = (float) $garantido->piso_mensal;
        $recebidoAte = fn (Carbon $limite): float => (float) Lancamento::query()
            ->where('regra_rateio_id', $regra->id)
            ->where('honorario', true)
            ->where('tipo', TipoLancamento::Receita)
            ->whereBetween('data_pagamento', [$inicio->toDateString(), $limite->toDateString()])
            ->sum('valor_pago');

        $linhas = collect();

        // Dia do salário: piso da pessoa garantida, com o caixa completando a diferença.
        $dia10 = $dia($datas['salario']);
        $pagoGarantido = round(min($pisoValor, $recebidoAte($dia10->copy()->subDay())), 2);
        $linhas->push($this->linha($dia10, $garantido, $pagoGarantido, 'regra', null, 'Piso mensal'));

        $falta = round($pisoValor - $pagoGarantido, 2);

        if ($falta > 0) {
            $linhas->push($this->linha($dia10, $garantido, $falta, 'caixa', $garantido->caixa_piso_id, 'Diferença do piso pago pelo caixa'));
        }

        // Dia da comissão: o que sobrou do que entrou até esse dia, divido pelos percentuais dos demais.
        $dia15 = $dia($datas['comissao_1']);
        $ultimoPagamento = $dia($datas['comissao_2']);
        $sobra = max(0, round($recebidoAte($dia15->copy()->subDay()) - $pagoGarantido, 2));
        $somaPercentuais = (float) $outros->sum(fn (RegraRateioItem $item): float => (float) $item->percentual);
        $pagoOutros = [];

        foreach ($outros as $item) {
            $parte = $somaPercentuais > 0 ? round($sobra * (float) $item->percentual / $somaPercentuais, 2) : 0;
            $pagoOutros[$item->id] = $parte;
            $linhas->push($this->linha($dia15, $item, $parte, 'regra', null, 'Divisão parcial'));
        }

        // Último dia: acerto final pelo total recebido no mês.
        $total = $recebidoAte($ultimoPagamento->copy()->subDay());
        $metaGarantido = max(round($total * (float) $garantido->percentual / 100, 2), $pisoValor);
        $linhas->push($this->linha($ultimoPagamento, $garantido, round($metaGarantido - $pagoGarantido, 2), 'regra', null, 'Acerto final'));

        foreach ($outros as $item) {
            $meta = round($total * (float) $item->percentual / 100, 2);
            $linhas->push($this->linha($ultimoPagamento, $item, round($meta - ($pagoOutros[$item->id] ?? 0), 2), 'regra', null, 'Acerto final'));
        }

        return $linhas->filter(fn (array $linha): bool => $linha['valor'] > 0)->values();
    }

    /**
     * @return array{data: string, beneficiario: string, valor: float, origem: string, caixa_id: int|null, descricao: string}
     */
    private function linha(Carbon $data, RegraRateioItem $item, float $valor, string $origem, ?int $caixaId, string $descricao): array
    {
        return [
            'data' => $data->toDateString(),
            'beneficiario' => $this->nome($item),
            'beneficiario_id' => $item->beneficiario_id,
            'valor' => $valor,
            'origem' => $origem,
            'caixa_id' => $caixaId,
            'descricao' => $descricao,
        ];
    }

    private function nome(RegraRateioItem $item): string
    {
        return match ($item->beneficiario_tipo) {
            TipoBeneficiario::Usuario => (string) User::query()->whereKey($item->beneficiario_id)->value('name'),
            default => (string) Contato::query()->whereKey($item->beneficiario_id)->value('nome'),
        };
    }
}

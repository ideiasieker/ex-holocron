<?php

namespace App\Services;

use App\Enums\TipoLancamento;
use App\Models\Lancamento;
use App\Models\RegraRateio;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Gera, no dia de cada pagamento do acerto, os lançamentos "a pagar" (pedido de 05/11/2026).
 * A confirmação do pagamento continua manual: a baixa é feita depois, pelas fichas ou pelo Financeiro.
 */
class GeracaoDoAcerto
{
    public function __construct(
        private AcertoMensalHonorarios $acerto,
        private Financeiro $financeiro,
    ) {}

    /**
     * @return int quantidade de lançamentos criados neste dia
     */
    public function gerarDoDia(CarbonInterface $dia, User $autor): int
    {
        $mes = $dia->copy()->startOfMonth();
        $criados = 0;

        RegraRateio::query()
            ->whereHas('itens', fn ($item) => $item->whereNotNull('piso_mensal'))
            ->get()
            ->each(function (RegraRateio $regra) use ($dia, $mes, $autor, &$criados): void {
                $this->acerto->calcular($regra, $mes)
                    ->where('data', $dia->toDateString())
                    ->each(function (array $linha) use ($regra, $mes, $autor, &$criados): void {
                        $chave = 'acerto:'.$regra->id.':'.$linha['beneficiario_id'].':'.$linha['origem'].':'.$linha['data'].':'.md5($linha['descricao']);

                        if (Lancamento::withTrashed()->where('idempotency_key', $chave)->exists()) {
                            return;
                        }

                        $this->financeiro->lancar([
                            'tipo' => TipoLancamento::Despesa,
                            'descricao' => 'Acerto '.$mes->format('m/Y').': '.$linha['beneficiario'].' ('.$linha['descricao'].')',
                            'categoria' => 'Acerto de honorários',
                            'valor' => $linha['valor'],
                            'data_competencia' => $mes->copy()->endOfMonth()->toDateString(),
                            'data_vencimento' => $linha['data'],
                            'caixa_id' => $linha['caixa_id'] ?? $regra->caixa_id,
                            'idempotency_key' => $chave,
                        ], $autor);

                        $criados++;
                    });
            });

        return $criados;
    }
}

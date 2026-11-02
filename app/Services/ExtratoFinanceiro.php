<?php

namespace App\Services;

use App\Enums\SituacaoLancamento;
use App\Enums\TipoLancamento;
use App\Models\Caixa;
use App\Models\ConexaoOneDrive;
use App\Models\Lancamento;
use App\Models\TransferenciaCaixa;
use App\Support\Exportacao;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Extrato mensal por caixa e listagem de lançamentos do mês, arquivados na pasta do financeiro no OneDrive.
 * Movimentos: lançamentos pagos (pela data de pagamento) e transferências aprovadas (pela data da transferência).
 */
class ExtratoFinanceiro
{
    public function __construct(private OneDrive $onedrive) {}

    /**
     * @return array{colunas: list<string>, linhas: list<list<mixed>>, saldo_inicial: float, saldo_final: float}
     */
    public function extratoDoCaixa(Caixa $caixa, Carbon $de, Carbon $ate): array
    {
        $movimentos = $this->movimentos($caixa);
        $saldoInicial = (float) $movimentos->filter(fn (array $m): bool => $m['data']->lt($de->copy()->startOfDay()))->sum('valor');

        $linhas = [];
        $saldo = $saldoInicial;

        foreach ($movimentos->filter(fn (array $m): bool => $m['data']->betweenIncluded($de->copy()->startOfDay(), $ate->copy()->endOfDay()))->sortBy('data')->values() as $movimento) {
            $saldo += $movimento['valor'];
            $linhas[] = [$movimento['data']->format('d/m/Y'), $movimento['descricao'], $movimento['valor'] >= 0 ? 'Entrada' : 'Saída', $movimento['valor'], $saldo];
        }

        return [
            'colunas' => ['Data', 'Descrição', 'Tipo', 'Valor', 'Saldo'],
            'linhas' => $linhas,
            'saldo_inicial' => $saldoInicial,
            'saldo_final' => $saldo,
        ];
    }

    /**
     * Gera e envia ao OneDrive os extratos de cada caixa ativo e a listagem de lançamentos do mês.
     *
     * @return int quantidade de arquivos enviados
     */
    public function arquivarMes(Carbon $mes): int
    {
        $pasta = ConexaoOneDrive::atual()?->financeiro_item_id;

        if ($pasta === null) {
            Log::warning('Extratos não arquivados: pasta do financeiro não escolhida em Configurações › Financeiro.');

            return 0;
        }

        $de = $mes->copy()->startOfMonth();
        $ate = $mes->copy()->endOfMonth();
        $periodo = 'Período: '.$de->format('d/m/Y').' a '.$ate->format('d/m/Y');
        $sufixo = $de->format('Y-m');
        $enviados = 0;

        foreach (Caixa::query()->where('ativo', true)->orderBy('nome')->get() as $caixa) {
            $extrato = $this->extratoDoCaixa($caixa, $de, $ate);
            $titulo = 'Extrato do caixa '.$caixa->nome;

            foreach (['xlsx', 'pdf'] as $formato) {
                $conteudo = Exportacao::arquivo($formato, $titulo, $extrato['colunas'], $extrato['linhas'], $periodo.' · saldo inicial R$ '.number_format($extrato['saldo_inicial'], 2, ',', '.').' · saldo final R$ '.number_format($extrato['saldo_final'], 2, ',', '.'));
                $this->onedrive->enviarArquivo($pasta, 'Extrato '.$caixa->nome.' '.$sufixo.'.'.$formato, $conteudo);
                $enviados++;
            }
        }

        $lancamentos = Lancamento::query()
            ->with(['processo:id,numero_cnj,codigo_pasta', 'contato:id,nome'])
            ->whereBetween('data_competencia', [$de, $ate])
            ->orderBy('data_competencia')
            ->orderBy('id')
            ->get();

        $linhas = $lancamentos->map(fn (Lancamento $lancamento): array => [
            $lancamento->data_competencia?->format('d/m/Y'),
            $lancamento->descricao,
            $lancamento->tipo->rotulo(),
            $lancamento->contato?->nome,
            $lancamento->processo?->numeroCnjFormatado() ?? $lancamento->processo?->codigo_pasta,
            $lancamento->situacao->rotulo(),
            (float) $lancamento->valor,
        ])->all();

        foreach (['xlsx', 'pdf'] as $formato) {
            $conteudo = Exportacao::arquivo($formato, 'Lançamentos', ['Competência', 'Descrição', 'Tipo', 'Contato', 'Processo', 'Situação', 'Valor'], $linhas, $periodo);
            $this->onedrive->enviarArquivo($pasta, 'Lançamentos '.$sufixo.'.'.$formato, $conteudo);
            $enviados++;
        }

        return $enviados;
    }

    /**
     * Movimentos com sinal: entradas positivas, saídas negativas.
     *
     * @return Collection<int, array{data: Carbon, descricao: string, valor: float}>
     */
    private function movimentos(Caixa $caixa): Collection
    {
        $lancamentos = Lancamento::query()
            ->where('caixa_id', $caixa->id)
            ->where('situacao', SituacaoLancamento::Pago->value)
            ->whereNotNull('data_pagamento')
            ->get()
            ->map(fn (Lancamento $lancamento): array => [
                'data' => $lancamento->data_pagamento->copy()->startOfDay(),
                'descricao' => $lancamento->descricao,
                'valor' => $lancamento->tipo === TipoLancamento::Receita ? (float) $lancamento->valor : -(float) $lancamento->valor,
            ]);

        $transferencias = TransferenciaCaixa::query()
            ->where('situacao', TransferenciaCaixa::APROVADA)
            ->where(fn ($consulta) => $consulta->where('caixa_origem_id', $caixa->id)->orWhere('caixa_destino_id', $caixa->id))
            ->with(['origem:id,nome', 'destino:id,nome'])
            ->get()
            ->map(fn (TransferenciaCaixa $transferencia): array => [
                'data' => $transferencia->data->copy()->startOfDay(),
                'descricao' => 'Transferência '.($transferencia->caixa_origem_id === $caixa->id ? 'para '.$transferencia->destino->nome : 'de '.$transferencia->origem->nome).': '.$transferencia->descricao,
                'valor' => $transferencia->caixa_destino_id === $caixa->id ? (float) $transferencia->valor : -(float) $transferencia->valor,
            ]);

        return $lancamentos->concat($transferencias)->values();
    }
}

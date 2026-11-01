<?php

namespace App\Services;

use App\Enums\TipoLancamento;
use App\Models\Contrato;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Contratos do cliente. Ao devolver o assinado, a inicial vence na data da assinatura e as parcelas
 * vencem no mesmo dia dos meses seguintes, uma por mês.
 */
class Contratos
{
    public function __construct(private Financeiro $financeiro) {}

    /**
     * Registra a assinatura e gera os lançamentos. Repetir a chamada não duplica nada.
     */
    public function registrarAssinatura(Contrato $contrato, Carbon $dataAssinatura, User $autor): Contrato
    {
        return DB::transaction(function () use ($contrato, $dataAssinatura, $autor): Contrato {
            $contrato = Contrato::query()->lockForUpdate()->findOrFail($contrato->id);

            if ($contrato->situacao === Contrato::ASSINADO) {
                return $contrato;
            }

            $processo = $contrato->processos()->orderBy('processos.id')->first();
            $caso = $contrato->casos()->orderBy('casos.id')->first();
            $base = [
                'tipo' => TipoLancamento::Receita,
                'honorario' => true,
                'categoria' => 'Honorários',
                'contato_id' => $contrato->contato_id,
                'processo_id' => $processo?->id,
                'caso_id' => $caso?->id,
                'contrato_id' => $contrato->id,
                'criado_por' => $autor->id,
            ];

            if ((float) $contrato->valor_inicial > 0) {
                $this->financeiro->lancar([...$base,
                    'descricao' => 'Inicial do contrato',
                    'valor' => $contrato->valor_inicial,
                    'data_competencia' => $dataAssinatura->toDateString(),
                    'data_vencimento' => $dataAssinatura->toDateString(),
                    'idempotency_key' => "contrato-{$contrato->id}-inicial",
                ], $autor);
            }

            for ($parcela = 1; $parcela <= $contrato->quantidade_parcelas; $parcela++) {
                $vencimento = $dataAssinatura->copy()->addMonthsNoOverflow($parcela)->toDateString();

                $this->financeiro->lancar([...$base,
                    'descricao' => "Parcela {$parcela}/{$contrato->quantidade_parcelas}",
                    'valor' => $contrato->valor_parcela,
                    'data_competencia' => $vencimento,
                    'data_vencimento' => $vencimento,
                    'parcela' => $parcela,
                    'total_parcelas' => $contrato->quantidade_parcelas,
                    'idempotency_key' => "contrato-{$contrato->id}-parcela-{$parcela}",
                ], $autor);
            }

            $contrato->update(['situacao' => Contrato::ASSINADO, 'data_assinatura' => $dataAssinatura->toDateString()]);

            return $contrato;
        });
    }
}

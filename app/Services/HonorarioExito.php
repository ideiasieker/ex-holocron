<?php

namespace App\Services;

use App\Enums\TipoLancamento;
use App\Models\Lancamento;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Honorário de êxito: percentual do valor executado, gerado quando o mandado de pagamento é expedido.
 * O percentual fica no processo e não muda depois que o lançamento existe.
 */
class HonorarioExito
{
    public function __construct(private Financeiro $financeiro) {}

    public function registrarMandado(Processo $processo, float $percentual, float $valorExecutado, Carbon $mandadoEm, User $autor): ?Lancamento
    {
        return DB::transaction(function () use ($processo, $percentual, $valorExecutado, $mandadoEm, $autor): ?Lancamento {
            $processo = Processo::query()->lockForUpdate()->findOrFail($processo->id);
            $jaGerado = Lancamento::query()->where('idempotency_key', "exito-processo-{$processo->id}")->exists();

            if ($jaGerado && (float) $processo->percentual_exito !== $percentual) {
                throw new LogicException('O percentual do êxito não pode mudar depois que o lançamento foi gerado.');
            }

            $processo->update([
                'percentual_exito' => $percentual,
                'valor_executado' => $valorExecutado,
                'mandado_pagamento_em' => $mandadoEm->toDateString(),
            ]);

            if ($jaGerado) {
                return null;
            }

            return $this->financeiro->lancar([
                'tipo' => TipoLancamento::Receita,
                'honorario' => true,
                'categoria' => 'Honorários de êxito',
                'descricao' => 'Honorário de êxito ('.number_format($percentual, 2, ',', '').'% de R$ '.number_format($valorExecutado, 2, ',', '.').')',
                'valor' => round($valorExecutado * $percentual / 100, 2),
                'data_competencia' => $mandadoEm->toDateString(),
                'data_vencimento' => $mandadoEm->toDateString(),
                'processo_id' => $processo->id,
                'contato_id' => $processo->contatos()->orderByPivot('principal', 'desc')->value('contatos.id'),
                'idempotency_key' => "exito-processo-{$processo->id}",
                'criado_por' => $autor->id,
            ], $autor);
        });
    }
}

<?php

namespace App\Services;

use App\Enums\Perfil;
use App\Enums\SituacaoLancamento;
use App\Enums\TipoLancamento;
use App\Models\Contrato;
use App\Models\Lancamento;
use App\Models\Processo;
use App\Models\User;
use App\Notifications\Aviso;
use App\Support\Avisos;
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
    /**
     * Vincula um processo ao contrato. Lançamentos ainda não pagos ou cancelados que estavam sem processo passam a apontar para ele.
     */
    public function vincularProcesso(Contrato $contrato, Processo $processo): void
    {
        DB::transaction(function () use ($contrato, $processo): void {
            $contrato->processos()->syncWithoutDetaching([$processo->id]);

            Lancamento::query()
                ->where('contrato_id', $contrato->id)
                ->whereNull('processo_id')
                ->whereIn('situacao', [SituacaoLancamento::Previsto, SituacaoLancamento::PagamentoInformado, SituacaoLancamento::Atrasado])
                ->update(['processo_id' => $processo->id]);
        });
    }

    public function registrarAssinatura(Contrato $contrato, Carbon $dataAssinatura, User $autor): Contrato
    {
        return DB::transaction(function () use ($contrato, $dataAssinatura, $autor): Contrato {
            $contrato = Contrato::query()->lockForUpdate()->findOrFail($contrato->id);

            if ($contrato->situacao === Contrato::ASSINADO) {
                return $contrato;
            }

            $processo = $contrato->processos()->orderBy('processos.id')->first();
            $base = [
                'tipo' => TipoLancamento::Receita,
                'honorario' => true,
                'categoria' => 'Honorários',
                'contato_id' => $contrato->contato_id,
                'processo_id' => $processo?->id,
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
                $vencimento = $contrato->dia_vencimento
                    ? $dataAssinatura->copy()->startOfMonth()->addMonthsNoOverflow($parcela)->day((int) $contrato->dia_vencimento)->toDateString()
                    : $dataAssinatura->copy()->addMonthsNoOverflow($parcela)->toDateString();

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

    /**
     * Contrato gerado e sem assinatura há mais de 7 dias: avisa Atendimento e Administrador, uma vez por contrato.
     */
    public function avisarAssinaturasAtrasadas(): int
    {
        $avisados = 0;

        $contratos = Contrato::query()
            ->where('situacao', Contrato::GERADO)
            ->whereHas('documentosGerados', fn ($consulta) => $consulta->where('created_at', '<=', now()->subDays(7)))
            ->with('contato:id,nome')
            ->get();

        foreach ($contratos as $contrato) {
            $jaAvisado = DB::table('notifications')
                ->where('type', Aviso::class)
                ->where('data->tipo', 'contrato_assinatura_atrasada')
                ->where('data->contrato_id', $contrato->id)
                ->exists();

            if ($jaAvisado) {
                continue;
            }

            $dados = ['contrato_id' => $contrato->id, 'link' => route('contratos.index')];
            $titulo = 'Contrato sem assinatura há mais de 7 dias';
            $mensagem = "{$contrato->contato?->nome}: o documento gerado ainda não voltou assinado.";

            Avisos::paraAdministradores('contrato_assinatura_atrasada', $titulo, $mensagem, $dados);

            User::query()->where('ativo', true)->where('perfil', Perfil::Atendimento)->get()
                ->each(fn (User $usuario) => Avisos::paraUsuario($usuario, 'contrato_assinatura_atrasada', $titulo, $mensagem, $dados));

            $avisados++;
        }

        return $avisados;
    }
}

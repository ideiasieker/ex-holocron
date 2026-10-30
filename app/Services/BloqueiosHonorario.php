<?php

namespace App\Services;

use App\Enums\AcaoAuditoria;
use App\Enums\MotivoBloqueio;
use App\Enums\SituacaoPrazo;
use App\Enums\SituacaoRateio;
use App\Enums\SituacaoTarefa;
use App\Enums\TipoBeneficiario;
use App\Models\BloqueioHonorario;
use App\Models\EstadoPrazo;
use App\Models\Lancamento;
use App\Models\LancamentoRateio;
use App\Models\Prazo;
use App\Models\Tarefa;
use App\Models\User;
use App\Models\ValorRetido;
use App\Support\Avisos;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Bloqueio de honorários por atraso (D20 a D25, D46):
 *
 * - Tarefa ou prazo em atraso cria um bloqueio para o responsável, ligado ao
 *   processo ou caso, e avisa o administrador (D20) e o usuário, com o valor
 *   retido e os processos (D23).
 * - Fica retida só a parte do usuário nos honorários **daquele** processo ou
 *   caso, ainda não paga: já prevista ou que entrar depois (D22, D46).
 *   Honorários de processos sem atraso continuam liberados para pagamento.
 * - Só honorários: salário não entra (D21).
 * - Liberação manual pelo administrador, com auditoria. Sem outro atraso no
 *   mesmo processo ou caso, os valores retidos ali são liberados e o
 *   administrador recebe o total a pagar (D24).
 */
class BloqueiosHonorario
{
    public function __construct(private Auditoria $auditoria) {}

    /**
     * Procura tarefas e prazos atrasados e cria os bloqueios que faltam.
     * Rodado todo dia pelo agendador (comando honorarios:verificar-atrasos).
     *
     * @return int Bloqueios criados
     */
    public function verificarAtrasos(): int
    {
        $criados = 0;

        Tarefa::query()
            ->whereIn('situacao', [SituacaoTarefa::Pendente, SituacaoTarefa::EmAndamento])
            ->whereDate('data', '<', today())
            ->with('responsaveis')
            ->each(function (Tarefa $tarefa) use (&$criados): void {
                foreach ($tarefa->responsaveis as $responsavel) {
                    $criados += (int) $this->bloquear($responsavel, MotivoBloqueio::TarefaAtrasada, $tarefa, $tarefa->processo_id, $tarefa->caso_id);
                }
            });

        Prazo::query()
            ->where('estado_id', EstadoPrazo::doSistema(SituacaoPrazo::Aberto)->id)
            ->whereDate('data_fim', '<', today())
            ->with('responsavel')
            ->each(function (Prazo $prazo) use (&$criados): void {
                $criados += (int) $this->bloquear($prazo->responsavel, MotivoBloqueio::PrazoAtrasado, $prazo, $prazo->processo_id, null);
            });

        return $criados;
    }

    /**
     * Liberação manual pelo administrador (D20, D24), registrada na auditoria (D14).
     */
    public function liberar(BloqueioHonorario $bloqueio, User $administrador, ?string $observacao = null): void
    {
        if (Gate::forUser($administrador)->denies('administrar-financeiro')) {
            throw new AuthorizationException('Só Administrador, Advogado Principal ou Financeiro libera bloqueio de honorários (D51).');
        }

        DB::transaction(function () use ($bloqueio, $administrador, $observacao): void {
            $bloqueio->update([
                'liberado_em' => now(),
                'liberado_por' => $administrador->id,
                'pendencia_ativa' => null,
                'observacao_liberacao' => $observacao,
            ]);

            $this->auditoria->registrar(
                acao: AcaoAuditoria::LiberarBloqueio,
                entidade: 'bloqueios_honorario',
                entidadeId: $bloqueio->id,
                dadosDepois: ['usuario_id' => $bloqueio->usuario_id, 'motivo' => $bloqueio->motivo->value, 'observacao' => $observacao],
            );

            $outrosNoMesmoVinculo = BloqueioHonorario::query()
                ->queAlcancam($bloqueio->usuario_id, $bloqueio->processo_id, $bloqueio->caso_id)
                ->exists();

            if (! $outrosNoMesmoVinculo) {
                $this->liberarRetidos($bloqueio);
            }
        });
    }

    /**
     * O usuário tem algum atraso ativo, em qualquer processo (painel, D25)?
     */
    public function estaBloqueado(User $usuario): bool
    {
        return BloqueioHonorario::query()->ativos()->where('usuario_id', $usuario->id)->exists();
    }

    private function bloquear(User $usuario, MotivoBloqueio $motivo, Model $referencia, ?int $processoId, ?int $casoId): bool
    {
        $pendencia = $usuario->id.'|'.$referencia->getMorphClass().':'.$referencia->getKey();

        if (BloqueioHonorario::query()->where('pendencia_ativa', $pendencia)->exists()) {
            return false;
        }

        DB::transaction(function () use ($usuario, $motivo, $referencia, $processoId, $casoId, $pendencia): void {
            BloqueioHonorario::create([
                'usuario_id' => $usuario->id,
                'motivo' => $motivo,
                'referencia_type' => $referencia->getMorphClass(),
                'referencia_id' => $referencia->getKey(),
                'processo_id' => $processoId,
                'caso_id' => $casoId,
                'pendencia_ativa' => $pendencia,
            ]);

            $this->reterPrevistos($usuario, $processoId, $casoId);
        });

        $processos = $this->processosEmAtraso($usuario);
        $retido = ValorRetido::query()->where('usuario_id', $usuario->id)->whereNull('liberado_em')->sum('valor');

        Avisos::paraAdministradores(
            'honorarios_bloqueados',
            'Honorários retidos por atraso',
            "{$usuario->name} tem {$motivo->rotulo()}. Os honorários dele nesse processo ficam retidos até a liberação.",
            ['usuario_id' => $usuario->id, 'processos' => $processos],
        );

        Avisos::paraUsuario(
            $usuario,
            'honorarios_retidos',
            'Seus honorários estão retidos',
            'Há pendências em atraso nos processos '.($processos === [] ? '(sem processo)' : implode(', ', $processos)).'. Valor retido até agora: '.Avisos::dinheiro($retido).'. Honorários de outros processos seguem normais.',
            ['processos' => $processos, 'valor_retido' => (float) $retido],
        );

        return true;
    }

    /**
     * Honorários do usuário naquele processo ou caso, ainda não pagos, passam
     * a retidos (D46).
     */
    private function reterPrevistos(User $usuario, ?int $processoId, ?int $casoId): void
    {
        if ($processoId === null && $casoId === null) {
            return;
        }

        LancamentoRateio::query()
            ->where('beneficiario_tipo', TipoBeneficiario::Usuario)
            ->where('beneficiario_id', $usuario->id)
            ->where('situacao', SituacaoRateio::Previsto)
            ->whereHas('lancamento', fn (Builder $lancamento) => $this->noVinculo($lancamento, $processoId, $casoId))
            ->get()
            ->each(function (LancamentoRateio $linha) use ($usuario, $processoId): void {
                $linha->update(['situacao' => SituacaoRateio::Retido]);

                ValorRetido::create([
                    'lancamento_rateio_id' => $linha->id,
                    'usuario_id' => $usuario->id,
                    'valor' => $linha->valor_aplicado,
                    'processos_ids' => $processoId !== null ? [$processoId] : [],
                ]);
            });
    }

    /**
     * Libera os valores retidos do usuário no processo ou caso do bloqueio.
     */
    private function liberarRetidos(BloqueioHonorario $bloqueio): void
    {
        $retidos = ValorRetido::query()
            ->where('usuario_id', $bloqueio->usuario_id)
            ->whereNull('liberado_em')
            ->whereHas('linhaDoRateio.lancamento', fn (Builder $lancamento) => $this->noVinculo($lancamento, $bloqueio->processo_id, $bloqueio->caso_id))
            ->with('linhaDoRateio')
            ->get();

        foreach ($retidos as $retido) {
            $retido->update(['liberado_em' => now()]);
            $retido->linhaDoRateio->update(['situacao' => SituacaoRateio::Liberado]);
        }

        $total = $retidos->sum(fn (ValorRetido $retido): float => (float) $retido->valor);

        if ($total > 0) {
            Avisos::paraAdministradores(
                'honorarios_liberados',
                'Honorários liberados para pagamento',
                "{$bloqueio->usuario->name} não tem mais atraso nesse processo. Valor de honorários a pagar: ".Avisos::dinheiro($total).'.',
                ['usuario_id' => $bloqueio->usuario_id, 'valor' => $total],
            );
        }
    }

    /**
     * @param  Builder<Lancamento>  $lancamento
     */
    private function noVinculo(Builder $lancamento, ?int $processoId, ?int $casoId): void
    {
        $lancamento->where(function (Builder $vinculo) use ($processoId, $casoId): void {
            $vinculo->whereRaw('0 = 1');

            if ($processoId !== null) {
                $vinculo->orWhere('processo_id', $processoId);
            }

            if ($casoId !== null) {
                $vinculo->orWhere('caso_id', $casoId);
            }
        });
    }

    /**
     * Números dos processos com pendência ativa do usuário (D23).
     *
     * @return list<string>
     */
    private function processosEmAtraso(User $usuario): array
    {
        return BloqueioHonorario::query()
            ->ativos()
            ->where('usuario_id', $usuario->id)
            ->whereNotNull('processo_id')
            ->with('processo')
            ->get()
            ->map(fn (BloqueioHonorario $bloqueio): string => $bloqueio->processo->numeroCnjFormatado() ?? $bloqueio->processo->codigo_publico)
            ->unique()
            ->values()
            ->all();
    }
}

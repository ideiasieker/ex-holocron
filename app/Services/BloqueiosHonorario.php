<?php

namespace App\Services;

use App\Enums\AcaoAuditoria;
use App\Enums\MotivoBloqueio;
use App\Enums\SituacaoPrazo;
use App\Enums\SituacaoRateio;
use App\Enums\SituacaoTarefa;
use App\Models\BloqueioHonorario;
use App\Models\EstadoPrazo;
use App\Models\Lancamento;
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
    /**
     * Data a partir da qual a regra geral vale: tarefa ou prazo atrasado bloqueia todos os honorários do usuário.
     * Até lá, o bloqueio vale só para o honorário do processo (D20 a D25, retenção de vigência).
     */
    public const INICIO_BLOQUEIO_GERAL = '2027-01-01';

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
            ->where('situacao', SituacaoTarefa::Pendente)
            ->whereDate('data', '<', today())
            ->with('responsaveis')
            ->each(function (Tarefa $tarefa) use (&$criados): void {
                foreach ($tarefa->responsaveis as $responsavel) {
                    $criados += (int) $this->bloquear($responsavel, MotivoBloqueio::TarefaAtrasada, $tarefa, $this->processoDoBloqueio($tarefa->processo_id));
                }
            });

        Prazo::query()
            ->where('estado_id', EstadoPrazo::doSistema(SituacaoPrazo::Aberto)->id)
            ->whereDate('data_fim', '<', today())
            ->with('responsavel')
            ->each(function (Prazo $prazo) use (&$criados): void {
                $criados += (int) $this->bloquear($prazo->responsavel, MotivoBloqueio::PrazoAtrasado, $prazo, $this->processoDoBloqueio($prazo->processo_id));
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
                ->queAlcancam($bloqueio->usuario_id, $bloqueio->processo_id)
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

    private function bloquear(User $usuario, MotivoBloqueio $motivo, Model $referencia, ?int $processoId): bool
    {
        $pendencia = $usuario->id.'|'.$referencia->getMorphClass().':'.$referencia->getKey();

        if (BloqueioHonorario::query()->where('pendencia_ativa', $pendencia)->exists()) {
            return false;
        }

        DB::transaction(function () use ($usuario, $motivo, $referencia, $processoId, $pendencia): void {
            BloqueioHonorario::create([
                'usuario_id' => $usuario->id,
                'motivo' => $motivo,
                'referencia_type' => $referencia->getMorphClass(),
                'referencia_id' => $referencia->getKey(),
                'processo_id' => $processoId,
                'pendencia_ativa' => $pendencia,
            ]);

        });

        $processos = $this->processosEmAtraso($usuario);

        Avisos::paraAdministradores(
            'honorarios_bloqueados',
            'Honorários retidos por atraso',
            "{$usuario->name} tem {$motivo->rotulo()}. Os honorários seguem para pagamento; a pendência é só informada.",
            ['usuario_id' => $usuario->id, 'processos' => $processos],
        );

        Avisos::paraUsuario(
            $usuario,
            'honorarios_retidos',
            'Há pendência em atraso',
            'Pendências em atraso nos processos '.($processos === [] ? '(sem processo)' : implode(', ', $processos)).'. Os honorários seguem para pagamento.',
            ['processos' => $processos],
        );

        return true;
    }

    /**
     * Libera os valores retidos do usuário no processo ou caso do bloqueio.
     */
    private function liberarRetidos(BloqueioHonorario $bloqueio): void
    {
        $retidos = ValorRetido::query()
            ->where('usuario_id', $bloqueio->usuario_id)
            ->whereNull('liberado_em')
            ->whereHas('linhaDoRateio.lancamento', fn (Builder $lancamento) => $this->noVinculo($lancamento, $bloqueio->processo_id))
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
    private function noVinculo(Builder $lancamento, ?int $processoId): void
    {
        // Bloqueio geral (processo nulo): alcança todos os honorários do usuário.
        if ($processoId === null) {
            $lancamento->whereRaw('1 = 1');

            return;
        }

        $lancamento->where(function (Builder $vinculo) use ($processoId): void {
            $vinculo->whereRaw('0 = 1')->orWhere('processo_id', $processoId);
        });
    }

    /**
     * Antes de INICIO_BLOQUEIO_GERAL, o bloqueio segue o processo. Depois, vale para todos os honorários (processo nulo).
     */
    private function processoDoBloqueio(?int $processoId): ?int
    {
        return now()->toDateString() >= self::INICIO_BLOQUEIO_GERAL ? null : $processoId;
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

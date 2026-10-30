<?php

namespace App\Services;

use App\Enums\AcaoAuditoria;
use App\Enums\MotivoBloqueio;
use App\Enums\SituacaoPrazo;
use App\Enums\SituacaoRateio;
use App\Enums\SituacaoTarefa;
use App\Models\BloqueioHonorario;
use App\Models\EstadoPrazo;
use App\Models\LancamentoRateio;
use App\Models\Prazo;
use App\Models\Tarefa;
use App\Models\User;
use App\Models\ValorRetido;
use App\Support\Avisos;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Bloqueio de honorários por atraso (D20 a D25):
 *
 * - Tarefa ou prazo em atraso bloqueia os honorários do responsável e avisa
 *   o administrador (D20) e o usuário, com o valor retido e os processos (D23).
 * - Só honorários: salário não entra (D21).
 * - Enquanto houver bloqueio, a parte do usuário em novos rateios fica retida (D22).
 * - Liberação é manual, pelo administrador, com auditoria. Sem pendências,
 *   os valores retidos são liberados e o administrador recebe o total a pagar (D24).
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
                    $criados += (int) $this->bloquear($responsavel, MotivoBloqueio::TarefaAtrasada, $tarefa, $tarefa->processo_id);
                }
            });

        Prazo::query()
            ->where('estado_id', EstadoPrazo::doSistema(SituacaoPrazo::Aberto)->id)
            ->whereDate('data_fim', '<', today())
            ->with('responsavel')
            ->each(function (Prazo $prazo) use (&$criados): void {
                $criados += (int) $this->bloquear($prazo->responsavel, MotivoBloqueio::PrazoAtrasado, $prazo, $prazo->processo_id);
            });

        return $criados;
    }

    /**
     * Liberação manual pelo administrador (D20, D24), registrada na auditoria (D14).
     */
    public function liberar(BloqueioHonorario $bloqueio, User $administrador, ?string $observacao = null): void
    {
        if (Gate::forUser($administrador)->denies('administrar-financeiro')) {
            throw new AuthorizationException('Só o administrador libera bloqueio de honorários (D20).');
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

            if (! BloqueioHonorario::query()->ativos()->where('usuario_id', $bloqueio->usuario_id)->exists()) {
                $this->liberarRetidos($bloqueio->usuario);
            }
        });
    }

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

        BloqueioHonorario::create([
            'usuario_id' => $usuario->id,
            'motivo' => $motivo,
            'referencia_type' => $referencia->getMorphClass(),
            'referencia_id' => $referencia->getKey(),
            'processo_id' => $processoId,
            'pendencia_ativa' => $pendencia,
        ]);

        $processos = $this->processosEmAtraso($usuario);
        $retido = ValorRetido::query()->where('usuario_id', $usuario->id)->whereNull('liberado_em')->sum('valor');

        Avisos::paraAdministradores(
            'honorarios_bloqueados',
            'Honorários bloqueados por atraso',
            "{$usuario->name} tem {$motivo->rotulo()}. Os honorários dele estão bloqueados até a liberação.",
            ['usuario_id' => $usuario->id, 'processos' => $processos],
        );

        Avisos::paraUsuario(
            $usuario,
            'honorarios_retidos',
            'Seus honorários estão bloqueados',
            'Há pendências em atraso nos processos '.($processos === [] ? '(sem processo)' : implode(', ', $processos)).'. Valor retido até agora: '.Avisos::dinheiro($retido).'.',
            ['processos' => $processos, 'valor_retido' => (float) $retido],
        );

        return true;
    }

    private function liberarRetidos(User $usuario): void
    {
        $retidos = ValorRetido::query()->where('usuario_id', $usuario->id)->whereNull('liberado_em')->get();

        foreach ($retidos as $retido) {
            $retido->update(['liberado_em' => now()]);
            LancamentoRateio::query()->whereKey($retido->lancamento_rateio_id)->first()?->update(['situacao' => SituacaoRateio::Liberado]);
        }

        $total = $retidos->sum(fn (ValorRetido $retido): float => (float) $retido->valor);

        if ($total > 0) {
            Avisos::paraAdministradores(
                'honorarios_liberados',
                'Honorários liberados para pagamento',
                "{$usuario->name} não tem mais pendências. Valor de honorários a pagar: ".Avisos::dinheiro($total).'.',
                ['usuario_id' => $usuario->id, 'valor' => $total],
            );
        }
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

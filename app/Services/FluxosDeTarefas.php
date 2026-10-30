<?php

namespace App\Services;

use App\Enums\TipoAcaoWorkflow;
use App\Models\User;
use App\Models\WorkflowRegra;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use LogicException;

/**
 * Cadastro dos fluxos de tarefas em Configurações (D10; núcleo D-63b). Só o
 * administrador cria, desliga e religa um fluxo.
 */
class FluxosDeTarefas
{
    /**
     * @param  array<string, mixed>  $dados  nome, grupo, gatilho, condicao
     * @param  list<array{tipo: TipoAcaoWorkflow|string, parametros: array<string, mixed>}>  $acoes
     */
    public function criar(array $dados, array $acoes, User $administrador): WorkflowRegra
    {
        $this->exigirAdministrador($administrador);

        if ($acoes === []) {
            throw new LogicException('O fluxo precisa de pelo menos uma ação.');
        }

        return DB::transaction(function () use ($dados, $acoes, $administrador): WorkflowRegra {
            $regra = WorkflowRegra::create([...$dados, 'ativo' => true, 'criado_por' => $administrador->id]);

            foreach (array_values($acoes) as $ordem => $acao) {
                $tipo = $acao['tipo'] instanceof TipoAcaoWorkflow ? $acao['tipo'] : TipoAcaoWorkflow::from($acao['tipo']);

                if ($tipo === TipoAcaoWorkflow::CriarTarefa && blank($acao['parametros']['descricao'] ?? null)) {
                    throw new LogicException('A ação "criar tarefa" precisa da descrição da tarefa.');
                }

                $regra->acoes()->create(['tipo' => $tipo, 'parametros' => $acao['parametros'], 'ordem' => $ordem + 1]);
            }

            return $regra;
        });
    }

    /**
     * Só o administrador desliga um fluxo automático (núcleo D-63b).
     */
    public function desligar(WorkflowRegra $regra, User $usuario): WorkflowRegra
    {
        $this->exigirAdministrador($usuario);

        $regra->update(['ativo' => false, 'desativado_por' => $usuario->id, 'desativado_em' => now()]);

        return $regra;
    }

    public function religar(WorkflowRegra $regra, User $usuario): WorkflowRegra
    {
        $this->exigirAdministrador($usuario);

        $regra->update(['ativo' => true, 'desativado_por' => null, 'desativado_em' => null]);

        return $regra;
    }

    /**
     * @throws AuthorizationException
     */
    private function exigirAdministrador(User $usuario): void
    {
        if (Gate::forUser($usuario)->denies('administrar-fluxos')) {
            throw new AuthorizationException('Só o administrador cria, desliga ou religa fluxos de tarefas (núcleo D-63b).');
        }
    }
}

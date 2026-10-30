<?php

namespace App\Services;

use App\Models\Caso;
use App\Models\Processo;
use App\Models\Tarefa;
use App\Models\Timesheet;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use LogicException;

/**
 * Timesheet (especificação 7.5; núcleo D-14): cada usuário lança só as
 * próprias horas, sempre com referência a processo ou caso. Um cronômetro
 * ativo por usuário, gravado no banco: fechar a aba não perde o tempo.
 */
class Cronometro
{
    public function ativo(User $usuario): ?Timesheet
    {
        return Timesheet::query()->where('cronometro_de', $usuario->id)->first();
    }

    public function iniciar(User $usuario, string $atividade, ?Tarefa $tarefa = null, ?Processo $processo = null, ?Caso $caso = null): Timesheet
    {
        if ($this->ativo($usuario) !== null) {
            throw new LogicException('Já existe um cronômetro ativo. Pare o atual antes de iniciar outro.');
        }

        try {
            return Timesheet::create([
                ...$this->referencias($atividade, $tarefa, $processo, $caso),
                'usuario_id' => $usuario->id,
                'iniciado_em' => now(),
                'cronometro_de' => $usuario->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new LogicException('Já existe um cronômetro ativo. Pare o atual antes de iniciar outro.');
        }
    }

    public function parar(User $usuario): Timesheet
    {
        $registro = $this->ativo($usuario) ?? throw new LogicException('Nenhum cronômetro ativo.');
        $fim = now();

        $registro->update([
            'encerrado_em' => $fim,
            'minutos' => $this->minutos($registro->iniciado_em, $fim),
            'cronometro_de' => null,
        ]);

        return $registro;
    }

    /**
     * Lançamento manual de horas já trabalhadas.
     */
    public function lancar(User $usuario, CarbonInterface $inicio, CarbonInterface $fim, string $atividade, ?Tarefa $tarefa = null, ?Processo $processo = null, ?Caso $caso = null): Timesheet
    {
        if ($fim->lessThanOrEqualTo($inicio)) {
            throw new LogicException('O fim precisa ser depois do início.');
        }

        return Timesheet::create([
            ...$this->referencias($atividade, $tarefa, $processo, $caso),
            'usuario_id' => $usuario->id,
            'iniciado_em' => $inicio,
            'encerrado_em' => $fim,
            'minutos' => $this->minutos($inicio, $fim),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function referencias(string $atividade, ?Tarefa $tarefa, ?Processo $processo, ?Caso $caso): array
    {
        if (trim($atividade) === '' && $tarefa === null) {
            throw new LogicException('Informe a tarefa ou a atividade.');
        }

        $processoId = $processo?->id ?? $tarefa?->processo_id;
        $casoId = $caso?->id ?? $tarefa?->caso_id;

        if ($processoId === null && $casoId === null) {
            throw new LogicException('O lançamento de horas precisa de referência a um processo ou caso (especificação 7.5).');
        }

        return [
            'atividade' => trim($atividade) !== '' ? $atividade : $tarefa->descricao,
            'tarefa_id' => $tarefa?->id,
            'processo_id' => $processoId,
            'caso_id' => $casoId,
        ];
    }

    private function minutos(CarbonInterface $inicio, CarbonInterface $fim): int
    {
        return max(1, (int) round($inicio->diffInSeconds($fim) / 60));
    }
}

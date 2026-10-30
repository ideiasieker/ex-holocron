<?php

namespace App\Jobs;

use App\Enums\GatilhoWorkflow;
use App\Models\WorkflowRegra;
use App\Services\MotorWorkflow;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Executa um fluxo de tarefas no worker de fila (D10).
 */
class ExecutarWorkflow implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120];

    /**
     * @param  array<string, mixed>  $contexto
     */
    public function __construct(
        public int $regraId,
        public string $gatilho,
        public array $contexto,
    ) {}

    public function handle(MotorWorkflow $motor): void
    {
        $regra = WorkflowRegra::query()->find($this->regraId);

        if ($regra === null) {
            return;
        }

        $motor->executar($regra, GatilhoWorkflow::from($this->gatilho), $this->contexto);
    }
}

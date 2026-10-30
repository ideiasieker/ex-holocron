<?php

namespace App\Jobs;

use App\Models\LogAuditoria;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Grava um registro no banco de auditoria. Roda no worker de fila.
 */
class GravarLogAuditoria implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /**
     * Segundos de espera entre tentativas, se o banco remoto falhar.
     *
     * @var list<int>
     */
    public array $backoff = [10, 30, 60, 300];

    /**
     * @param  array<string, mixed>  $dados
     */
    public function __construct(public array $dados) {}

    public function handle(): void
    {
        LogAuditoria::create($this->dados);
    }
}

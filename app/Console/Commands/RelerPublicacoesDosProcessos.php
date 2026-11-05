<?php

namespace App\Console\Commands;

use App\Jobs\ColetarPublicacoesDosProcessos;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Leitura única do histórico das publicações de todos os processos monitorados, a partir de uma data.
 * Fraciona por mês: cada mês vira uma tarefa na fila, então uma parada afeta só o mês em curso.
 */
#[Signature('publicacoes:reler-processos {--desde=2026-01-01 : Data inicial (AAAA-MM-DD) das publicações a importar}')]
#[Description('Lê o DJEN de todos os processos monitorados desde a data informada, em tarefas mensais pela fila.')]
class RelerPublicacoesDosProcessos extends Command
{
    public function handle(): int
    {
        $desde = Carbon::createFromFormat('Y-m-d', (string) $this->option('desde'), 'America/Sao_Paulo');

        if ($desde === false || $desde->isFuture()) {
            $this->error('Informe uma data válida, no formato AAAA-MM-DD, que não seja futura.');

            return self::FAILURE;
        }

        $hoje = now('America/Sao_Paulo')->startOfDay();
        $tarefas = 0;

        for ($inicio = $desde->copy()->startOfMonth(); $inicio->lte($hoje); $inicio->addMonth()) {
            $inicioDoPeriodo = $inicio->lt($desde) ? $desde->copy() : $inicio->copy();
            $fimDoPeriodo = $inicio->copy()->endOfMonth()->min($hoje);

            ColetarPublicacoesDosProcessos::dispatch($inicioDoPeriodo->toDateString(), $fimDoPeriodo->toDateString());
            $tarefas++;
        }

        $this->info("{$tarefas} tarefas de leitura enviadas para a fila, desde {$desde->format('d/m/Y')} até hoje. Execute um worker da fila para processar.");

        return self::SUCCESS;
    }
}

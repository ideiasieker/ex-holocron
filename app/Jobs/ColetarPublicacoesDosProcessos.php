<?php

namespace App\Jobs;

use App\Models\ProcessoMonitorado;
use App\Services\ComunicaPje;
use App\Services\ImportadorComunica;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Coleta diária das publicações do DJEN por número CNJ, para os processos monitorados.
 * Complementa a coleta por OAB: publicações de advogados fora das OABs monitoradas também entram.
 * Importa só as disponibilizadas nos últimos 2 dias (sobra de um dia para não perder nada). Um processo com erro não derruba os outros.
 */
class ColetarPublicacoesDosProcessos implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /** Intervalo entre processos, em microssegundos (500 ms), para não sobrecarregar a API. */
    private const ESPACAMENTO_US = 500_000;

    public function handle(ComunicaPje $comunica, ImportadorComunica $importador): void
    {
        $limite = now('America/Sao_Paulo')->subDays(2)->startOfDay();

        ProcessoMonitorado::query()
            ->where('ativo', true)
            ->whereHas('processo')
            ->with('processo')
            ->chunkById(100, function ($monitorados) use ($comunica, $importador, $limite): void {
                foreach ($monitorados as $monitorado) {
                    $numero = $monitorado->processo?->numero_cnj;

                    if (blank($numero)) {
                        continue;
                    }

                    try {
                        $itens = $comunica->comunicacoesDoProcesso($numero);
                    } catch (RuntimeException $erro) {
                        Log::warning('Coleta de publicações falhou para um processo monitorado', ['processo_id' => $monitorado->processo_id, 'erro' => $erro->getMessage()]);

                        continue;
                    }

                    $itens
                        ->filter(fn (array $item): bool => filled($item['data_disponibilizacao'] ?? null)
                            && Carbon::parse($item['data_disponibilizacao'])->gte($limite))
                        ->each(fn (array $item) => $importador->importar($item));

                    usleep(self::ESPACAMENTO_US);
                }
            });
    }
}

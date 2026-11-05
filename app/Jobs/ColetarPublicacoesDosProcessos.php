<?php

namespace App\Jobs;

use App\Models\ProcessoMonitorado;
use App\Services\ComunicaPje;
use App\Services\ImportadorComunica;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;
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

    /** Tempo máximo por execução: a coleta de todos os processos passa do limite padrão do worker (60 s). */
    public int $timeout = 3600;

    /** Uma nova tentativa, sem duplicar: a chave de deduplicação impede publicações repetidas. */
    public int $tries = 2;

    /**
     * @param  ?string  $desde  data (AAAA-MM-DD) a partir da qual importar; sem ela, só os últimos 2 dias.
     * @param  ?string  $ate  data (AAAA-MM-DD) até a qual importar; sem ela, sem limite superior.
     */
    /**
     * @param  ?list<int>  $lote  ids dos monitorados deste lote (leitura por período, em partes).
     */
    /** Tarefas antigas da fila não têm o lote: o padrão evita erro ao reprocessá-las. */
    private ?array $lote = null;

    public function __construct(private ?string $desde = null, private ?string $ate = null, ?array $lote = null)
    {
        $this->lote = $lote;
    }

    /** Intervalo entre processos, em microssegundos (500 ms), para não sobrecarregar a API. */
    private const ESPACAMENTO_US = 500_000;

    public function handle(ComunicaPje $comunica, ImportadorComunica $importador): void
    {
        $limiteSuperior = $this->ate !== null ? Carbon::parse($this->ate, 'America/Sao_Paulo')->endOfDay() : null;

        $limite = $this->desde !== null
            ? Carbon::parse($this->desde, 'America/Sao_Paulo')->startOfDay()
            : now('America/Sao_Paulo')->subDays(2)->startOfDay();

        // Leitura por período: separa os processos em lotes de 50, uma tarefa por lote, para cada tarefa terminar dentro do limite.
        if ($this->desde !== null && $this->lote === null) {
            ProcessoMonitorado::query()
                ->whereHas('processo')
                ->orderBy('id')
                ->pluck('id')
                ->chunk(50)
                ->each(fn ($ids) => self::dispatch($this->desde, $this->ate, $ids->values()->all()));

            return;
        }

        // Todo processo com número CNJ entra, vinculado ao DataJud ou não: o vínculo só liga a consulta de movimentações.
        ProcessoMonitorado::query()
            ->whereHas('processo')
            ->when($this->lote !== null, fn ($consulta) => $consulta->whereIn('id', $this->lote))
            ->with('processo')
            ->chunkById(100, function ($monitorados) use ($comunica, $importador, $limite, $limiteSuperior): void {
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
                            && Carbon::parse($item['data_disponibilizacao'])->gte($limite)
                            && ($limiteSuperior === null || Carbon::parse($item['data_disponibilizacao'])->lte($limiteSuperior)))
                        ->each(function (array $item) use ($importador, $monitorado): void {
                            // Mesma publicação já gravada (chave de deduplicação): ignora, sem parar a coleta.
                            try {
                                $importador->importar($item);
                            } catch (QueryException $erro) {
                                Log::info('Publicação já existente ignorada na coleta por processo', ['processo_id' => $monitorado->processo_id, 'id_externo' => $item['id'] ?? null, 'erro' => $erro->getMessage()]);
                            }
                        });

                    usleep(self::ESPACAMENTO_US);
                }
            });
    }
}

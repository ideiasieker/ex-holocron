<?php

namespace App\Jobs;

use App\Models\OabMonitorada;
use App\Services\ComunicaPje;
use App\Services\ImportadorComunica;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Leitura das publicações (madrugada, horário sorteado): consulta o Comunica PJe pelas OABs monitoradas,
 * do dia anterior até hoje, e grava o que for novo. Uma OAB com erro não derruba as outras.
 */
class ColetarPublicacoes implements ShouldQueue
{
    use Queueable;

    public function handle(ComunicaPje $comunica, ImportadorComunica $importador): void
    {
        $inicio = now('America/Sao_Paulo')->subDay()->startOfDay();
        $fim = now('America/Sao_Paulo')->startOfDay();
        $processos = [];

        OabMonitorada::query()
            ->where('ativo', true)
            ->with('usuario')
            ->get()
            ->each(function (OabMonitorada $oab) use ($comunica, $importador, $inicio, $fim, &$processos): void {
                if (blank($oab->numero()) || blank($oab->uf())) {
                    return;
                }

                try {
                    $itens = $comunica->comunicacoesDaOab($oab->numero(), $oab->uf(), $inicio, $fim);
                } catch (RuntimeException $erro) {
                    Log::warning('Coleta de publicações falhou para uma OAB monitorada', ['oab_monitorada_id' => $oab->id, 'erro' => $erro->getMessage()]);

                    return;
                }

                foreach ($itens as $item) {
                    $publicacao = $importador->importar($item, $oab);

                    if ($publicacao->processo_id !== null) {
                        $processos[$publicacao->processo_id] = true;
                    }
                }
            });

        // Uma atualização do DataJud por processo, uma por segundo (limite de 120 requisições por minuto).
        collect(array_keys($processos))->values()->each(fn (int $processoId, int $posicao) => SincronizarDataJudDoProcesso::dispatch($processoId)->delay(now()->addSeconds($posicao)));
    }
}

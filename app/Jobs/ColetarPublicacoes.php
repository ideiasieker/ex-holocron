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
        OabMonitorada::query()
            ->where('ativo', true)
            ->with('usuario')
            ->get()
            ->each(function (OabMonitorada $oab) use ($comunica, $importador, $inicio, $fim): void {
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
                    $importador->importar($item, $oab);
                }
            });

        // O DataJud não é consultado aqui: as consultas seguem a agenda própria (ConsultaAgendadaDataJud), na janela da madrugada.
    }
}

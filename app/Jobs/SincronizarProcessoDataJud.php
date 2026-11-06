<?php

namespace App\Jobs;

use App\Enums\EventoCaso;
use App\Enums\TipoProcesso;
use App\Models\Processo;
use App\Models\ProcessoMonitorado;
use App\Services\AndamentosDataJud;
use App\Services\LinhaDoTempo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Consulta imediata do DataJud quando um processo recebe o número CNJ. Com a data de distribuição,
 * busca no DJEN as publicações desse número a partir dela.
 */
class SincronizarProcessoDataJud implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 2;

    public function __construct(public int $processoId) {}

    public function handle(AndamentosDataJud $andamentos, LinhaDoTempo $linha): void
    {
        $processo = Processo::query()->find($this->processoId);

        if ($processo === null || $processo->tipo !== TipoProcesso::Judicial || $processo->numero_cnj === null) {
            return;
        }

        $distribuicaoAntes = $processo->data_distribuicao?->toDateString();

        $andamentos->sincronizar($processo);
        $processo->refresh();

        $distribuicao = $processo->data_distribuicao?->toDateString();

        if ($distribuicao === null) {
            return;
        }

        if ($distribuicao !== $distribuicaoAntes) {
            $linha->registrar($processo, EventoCaso::Distribuicao, 'Distribuído em '.$processo->data_distribuicao->format('d/m/Y').' (DataJud).');
        }

        $monitorado = ProcessoMonitorado::query()->where('processo_id', $processo->id)->value('id');

        if ($monitorado !== null) {
            ColetarPublicacoesDosProcessos::dispatch($distribuicao, null, [$monitorado]);
        }
    }
}

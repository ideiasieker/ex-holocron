<?php

namespace App\Jobs;

use App\Models\Processo;
use App\Services\AndamentosDataJud;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use LogicException;
use RuntimeException;

/**
 * Atualiza a linha do tempo de um processo com o DataJud, depois que sai publicação dele no DJEN.
 * Uma tentativa só: se falhar, o botão manual na tela do processo continua disponível.
 */
class SincronizarDataJudDoProcesso implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $processoId) {}

    public function handle(AndamentosDataJud $andamentos): void
    {
        $processo = Processo::query()->find($this->processoId);

        if ($processo === null) {
            return;
        }

        try {
            $andamentos->sincronizar($processo);
        } catch (LogicException|RuntimeException $erro) {
            Log::warning('Atualização do DataJud pulada para o processo', ['processo_id' => $this->processoId, 'motivo' => $erro->getMessage()]);
        }
    }
}

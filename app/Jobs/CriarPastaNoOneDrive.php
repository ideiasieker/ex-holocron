<?php

namespace App\Jobs;

use App\Exceptions\OneDriveException;
use App\Models\Area;
use App\Models\Caso;
use App\Models\Processo;
use App\Services\PastasOneDrive;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Cria a pasta no OneDrive fora da requisição, pelo worker (especificação
 * 8.3; D-58: processo nasce com pasta; D-71: caso usa a pasta do cliente).
 * Sem OneDrive pronto ou área sem pasta, não faz nada: a ficha mostra o
 * botão "Criar pasta" para quando estiver pronto.
 */
class CriarPastaNoOneDrive implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public string $tipo, public int $id) {}

    public function handle(PastasOneDrive $pastas): void
    {
        if (! $pastas->pronto()) {
            return;
        }

        try {
            if ($this->tipo === 'processo') {
                $processo = Processo::query()->find($this->id);

                if ($processo !== null && $processo->area?->pasta_prefixo) {
                    $pastas->pastaDoProcesso($processo);
                }

                return;
            }

            $caso = Caso::query()->find($this->id);
            $area = $caso?->area_id ? Area::query()->find($caso->area_id) : null;
            $cliente = $caso?->contatos()->wherePivot('principal', true)->first() ?? $caso?->contatos()->first();

            if ($cliente !== null && $area?->pasta_prefixo) {
                $pastas->pastaDoCliente($cliente, $area);
            }
        } catch (OneDriveException $erro) {
            Log::warning('Pasta no OneDrive não criada', ['tipo' => $this->tipo, 'id' => $this->id, 'erro' => $erro->getMessage()]);
        }
    }
}

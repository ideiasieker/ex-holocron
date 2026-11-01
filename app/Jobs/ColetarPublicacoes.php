<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Leitura das publicações (madrugada, horário sorteado). A integração com DataJud e Comunica ainda não está
 * configurada: por enquanto o job só registra a execução e não grava publicações.
 */
class ColetarPublicacoes implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        Log::info('Leitura de publicações agendada: integração DataJud/Comunica ainda não configurada.');
    }
}

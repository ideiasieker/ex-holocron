<?php

namespace App\Console\Commands;

use App\Jobs\ColetarPublicacoes;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Sorteia um horário aleatório entre 00h e 06h para a leitura das publicações do dia.
 */
#[Signature('publicacoes:agendar-coleta')]
#[Description('Agenda a leitura das publicações em horário aleatório na madrugada')]
class AgendarColetaPublicacoes extends Command
{
    public function handle(): int
    {
        $inicio = now()->startOfDay();
        $minutos = random_int(0, 6 * 60 - 1);
        $quando = $inicio->copy()->addMinutes($minutos);

        ColetarPublicacoes::dispatch()->delay($quando);

        $this->info('Leitura das publicações agendada para '.$quando->format('H:i').'.');

        return self::SUCCESS;
    }
}

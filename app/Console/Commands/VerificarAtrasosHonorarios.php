<?php

namespace App\Console\Commands;

use App\Services\BloqueiosHonorario;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Bloqueia honorários de quem tem tarefa ou prazo em atraso (D20).
 * Agendado para rodar todo dia.
 */
#[Signature('honorarios:verificar-atrasos')]
#[Description('Bloqueia honorários de responsáveis com tarefa ou prazo em atraso (D20)')]
class VerificarAtrasosHonorarios extends Command
{
    public function handle(BloqueiosHonorario $bloqueios): int
    {
        $criados = $bloqueios->verificarAtrasos();

        $this->info("Bloqueios novos: {$criados}.");

        return self::SUCCESS;
    }
}

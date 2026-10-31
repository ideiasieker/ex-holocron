<?php

namespace App\Console\Commands;

use App\Services\Prazos;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Avisa o responsável no dia útil anterior ao fim do prazo (núcleo D-27,
 * D-87a). Agendado todo dia.
 */
#[Signature('prazos:avisar-vencimentos')]
#[Description('Avisa o responsável dos prazos que vencem no próximo dia útil (D-27)')]
class AvisarPrazosVencendo extends Command
{
    public function handle(Prazos $prazos): int
    {
        $avisados = $prazos->avisarVencimentos();

        $this->info("Prazos avisados: {$avisados}.");

        return self::SUCCESS;
    }
}

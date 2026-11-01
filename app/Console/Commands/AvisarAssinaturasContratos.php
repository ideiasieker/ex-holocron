<?php

namespace App\Console\Commands;

use App\Services\Contratos;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Avisa Atendimento e Administrador quando o contrato gerado não volta assinado em 7 dias.
 */
#[Signature('contratos:avisar-assinaturas')]
#[Description('Avisa quando um contrato gerado não volta assinado em 7 dias')]
class AvisarAssinaturasContratos extends Command
{
    public function handle(Contratos $contratos): int
    {
        $avisados = $contratos->avisarAssinaturasAtrasadas();

        $this->info("Contratos avisados: {$avisados}.");

        return self::SUCCESS;
    }
}

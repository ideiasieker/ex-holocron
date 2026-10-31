<?php

namespace App\Console\Commands;

use App\Services\Atendimentos;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Avisa o administrador dos atendimentos virtuais sem gravação depois de
 * 2 dias úteis (núcleo D-80, D-85). Agendado de hora em hora.
 */
#[Signature('atendimentos:avisar-gravacoes')]
#[Description('Avisa o administrador dos atendimentos virtuais sem o link da gravação (D-80)')]
class AvisarGravacoesPendentes extends Command
{
    public function handle(Atendimentos $atendimentos): int
    {
        $avisados = $atendimentos->avisarGravacoesPendentes();

        $this->info("Atendimentos avisados: {$avisados}.");

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Services\ConsultaAgendadaDataJud;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Consulta automática do DataJud (roda a cada 15 minutos, entre 18h e 6h). Regras em ConsultaAgendadaDataJud.
 */
#[Signature('datajud:consultar-processos')]
#[Description('Consulta o DataJud dos processos monitorados que estão no horário (somente entre 18h e 6h)')]
class ConsultarProcessosDataJud extends Command
{
    public function handle(ConsultaAgendadaDataJud $agenda): int
    {
        $resultado = $agenda->executar(now());

        if (! $agenda->dentroDaJanela(now())) {
            $this->info('Fora da janela de consulta (18h às 6h). Nada consultado.');

            return self::SUCCESS;
        }

        $this->info("Consultados: {$resultado['consultados']}. Falhas: {$resultado['falhas']}.".($resultado['bloqueado'] ? ' Rodada parada pelo DataJud.' : ''));

        return self::SUCCESS;
    }
}

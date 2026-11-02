<?php

namespace App\Console\Commands;

use App\Enums\ModalidadeAtendimento;
use App\Models\Atendimento;
use App\Services\MeetAtendimento;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Busca no Google Meet a gravação dos atendimentos virtuais de 24 horas a 14 dias depois da data agendada (a gravação pode levar até 24 horas para aparecer) que ainda não têm o link.
 */
#[Signature('atendimentos:buscar-gravacoes')]
#[Description('Procura no Google Meet o link da gravação dos atendimentos virtuais recentes')]
class BuscarGravacoesMeet extends Command
{
    public function handle(MeetAtendimento $meet): int
    {
        $encontradas = 0;
        $falhas = 0;

        Atendimento::query()
            ->where('modalidade', ModalidadeAtendimento::Virtual)
            ->whereNotNull('link_meet')
            ->where(fn ($consulta) => $consulta->whereNull('link_gravacao')->orWhere('link_gravacao', ''))
            ->where('realizado_em', '<=', now()->subDay())
            ->where('realizado_em', '>=', now()->subDays(14))
            ->orderBy('id')
            ->each(function (Atendimento $atendimento) use ($meet, &$encontradas, &$falhas): void {
                try {
                    if ($meet->buscarGravacao($atendimento) !== null) {
                        $encontradas++;
                    }
                } catch (RuntimeException $erro) {
                    $falhas++;
                    $this->error("Atendimento {$atendimento->id}: {$erro->getMessage()}");
                }
            });

        $this->info("Gravações encontradas: {$encontradas}. Falhas: {$falhas}.");

        return self::SUCCESS;
    }
}

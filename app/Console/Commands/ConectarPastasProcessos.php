<?php

namespace App\Console\Commands;

use App\Exceptions\OneDriveException;
use App\Models\PastaOneDrive;
use App\Models\Processo;
use App\Services\PastasOneDrive;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Liga, no sistema, cada processo à pasta que já existe no OneDrive com o código dele (ex.: N100.5).
 * Não cria, move nem altera nada no OneDrive: só lê as pastas e grava a ligação no banco.
 */
#[Signature('onedrive:conectar-pastas-processos {--simular : Mostra o que seria ligado, sem gravar}')]
#[Description('Liga os processos às pastas existentes no OneDrive pelo código, sem alterar o OneDrive')]
class ConectarPastasProcessos extends Command
{
    public function handle(PastasOneDrive $pastas): int
    {
        $porCodigo = $pastas->pastasComCodigo(true);
        $ligados = 0;
        $semPasta = 0;
        $varias = 0;
        $falhas = 0;

        Processo::query()
            ->whereNotNull('codigo_pasta')
            ->with('area')
            ->orderBy('id')
            ->chunkById(100, function ($processos) use ($pastas, $porCodigo, &$ligados, &$semPasta, &$varias, &$falhas): void {
                foreach ($processos as $processo) {
                    if (PastaOneDrive::query()->where('referencia_type', $processo->getMorphClass())->where('referencia_id', $processo->id)->where('tipo', PastaOneDrive::PRINCIPAL)->exists()) {
                        continue;
                    }

                    $encontradas = $porCodigo[mb_strtoupper((string) $processo->codigo_pasta)] ?? [];

                    if ($encontradas === []) {
                        $semPasta++;

                        continue;
                    }

                    if (count($encontradas) > 1) {
                        $varias++;
                        $this->warn("Mais de uma pasta para {$processo->codigo_pasta}: conferir manualmente.");

                        continue;
                    }

                    if ($this->option('simular')) {
                        $ligados++;
                        $this->line("Ligaria {$processo->codigo_pasta} → {$encontradas[0]['nome']} ({$encontradas[0]['onde']})");

                        continue;
                    }

                    try {
                        $pastas->associar($processo, $encontradas[0]['id'], true);
                        $ligados++;
                    } catch (OneDriveException $erro) {
                        $falhas++;
                        $this->warn("{$processo->codigo_pasta}: {$erro->getMessage()}");
                    }
                }
            });

        $this->info(($this->option('simular') ? 'Simulação: ' : '')."Ligados: {$ligados}. Sem pasta: {$semPasta}. Com mais de uma pasta: {$varias}. Falhas: {$falhas}.");

        return self::SUCCESS;
    }
}

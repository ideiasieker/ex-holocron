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
 * Liga cada processo importado do Astrea à pasta raiz do cliente no OneDrive, pelo código
 * (N100 → "N100 - NOME DO CLIENTE"). Só associa uma pasta quando há exatamente uma com o código.
 * Nada é criado nem movido no OneDrive.
 */
#[Signature('astrea:vincular-pastas {--simular : Mostra o que seria ligado, sem gravar}')]
#[Description('Liga os processos do Astrea à pasta raiz do cliente no OneDrive, pelo código')]
class VincularPastasAstrea extends Command
{
    public function handle(PastasOneDrive $pastas): int
    {
        if (! $pastas->pronto()) {
            $this->error('O OneDrive não está conectado neste ambiente.');

            return self::FAILURE;
        }

        $porCodigo = $pastas->pastasComCodigo(true);
        $ligados = 0;
        $jaLigados = 0;
        $semPasta = [];
        $duplicadas = [];

        Processo::query()->whereNotNull('codigo_pasta')->orderBy('id')->chunkById(200, function ($processos) use ($pastas, $porCodigo, &$ligados, &$jaLigados, &$semPasta, &$duplicadas): void {
            foreach ($processos as $processo) {
                $temPrincipal = PastaOneDrive::query()
                    ->where('referencia_type', $processo->getMorphClass())
                    ->where('referencia_id', $processo->getKey())
                    ->where('tipo', PastaOneDrive::PRINCIPAL)
                    ->exists();

                if ($temPrincipal) {
                    $jaLigados++;

                    continue;
                }

                $candidatas = $porCodigo[mb_strtoupper(preg_replace('/\.\d+$/', '', $processo->codigo_pasta))] ?? [];

                if ($candidatas === []) {
                    $semPasta[] = $processo->codigo_pasta;

                    continue;
                }

                if (count($candidatas) > 1) {
                    $duplicadas[] = $processo->codigo_pasta;

                    continue;
                }

                if ($this->option('simular')) {
                    $ligados++;

                    continue;
                }

                try {
                    $pastas->associar($processo, $candidatas[0]['id'], true);
                    $ligados++;
                } catch (OneDriveException $erro) {
                    $semPasta[] = $processo->codigo_pasta.' ('.$erro->getMessage().')';
                }
            }
        });

        $semPasta = array_values(array_unique($semPasta));
        $duplicadas = array_values(array_unique($duplicadas));

        $this->info(($this->option('simular') ? 'Seriam ligados: ' : 'Ligados: ').$ligados.' · já ligados: '.$jaLigados.' · sem pasta: '.count($semPasta).' · pasta duplicada: '.count($duplicadas));

        if ($semPasta !== []) {
            $this->warn('Sem pasta no OneDrive: '.implode(', ', array_slice($semPasta, 0, 50)));
        }

        if ($duplicadas !== []) {
            $this->warn('Mais de uma pasta com o mesmo código (conferir antes): '.implode(', ', array_slice($duplicadas, 0, 50)));
        }

        return self::SUCCESS;
    }
}

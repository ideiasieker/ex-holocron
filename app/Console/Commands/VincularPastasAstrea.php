<?php

namespace App\Console\Commands;

use App\Exceptions\OneDriveException;
use App\Models\Contato;
use App\Models\Processo;
use App\Services\PastasOneDrive;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Pasta raiz do cliente no OneDrive (N100 → "N100 - NOME DO CLIENTE"). A pasta é ligada ao
 * cliente (um vínculo por cliente); os processos usam a pasta raiz pelo código, sem vínculo próprio.
 * O código de pasta do processo é gravado como raiz (N100.27 vira N100). Nada é criado no OneDrive.
 */
#[Signature('astrea:vincular-pastas {--simular : Mostra o que seria ligado, sem gravar}')]
#[Description('Liga a pasta raiz de cada cliente do Astrea no OneDrive, pelo código dos processos')]
class VincularPastasAstrea extends Command
{
    private const PADRAO_SUFIXO = '/\.\d+$/';

    public function handle(PastasOneDrive $pastas): int
    {
        if (! $pastas->pronto()) {
            $this->error('O OneDrive não está conectado neste ambiente.');

            return self::FAILURE;
        }

        // Processo guarda a pasta principal, não a subpasta.
        Processo::query()->where('codigo_pasta', 'like', '%.%')->orderBy('id')->each(function (Processo $processo): void {
            $processo->forceFill(['codigo_pasta' => preg_replace(self::PADRAO_SUFIXO, '', $processo->codigo_pasta)])->saveQuietly();
        });

        $porCodigo = $pastas->pastasComCodigo(true);

        // Um cliente por código de pasta: o primeiro processo com cliente define a raiz.
        $raizDoCliente = [];
        Processo::query()->whereNotNull('codigo_pasta')->orderBy('id')->each(function (Processo $processo) use (&$raizDoCliente, $pastas): void {
            $cliente = $pastas->clienteDoProcesso($processo);
            if ($cliente !== null && ! isset($raizDoCliente[$cliente->id])) {
                $raizDoCliente[$cliente->id] = $processo->codigo_pasta;
            }
        });

        $ligados = 0;
        $jaLigados = 0;
        $semPasta = [];
        $duplicadas = [];

        foreach ($raizDoCliente as $clienteId => $codigo) {
            $cliente = Contato::query()->find($clienteId);

            if ($cliente === null || $pastas->pastaDe($cliente) !== null) {
                $jaLigados++;

                continue;
            }

            $candidatas = $porCodigo[mb_strtoupper($codigo)] ?? [];

            if ($candidatas === []) {
                $semPasta[] = $codigo;

                continue;
            }

            if (count($candidatas) > 1) {
                $duplicadas[] = $codigo;

                continue;
            }

            if ($this->option('simular')) {
                $ligados++;

                continue;
            }

            try {
                $pastas->associar($cliente, $candidatas[0]['id'], true);
                if (blank($cliente->codigo_pasta)) {
                    $cliente->forceFill(['codigo_pasta' => $codigo])->saveQuietly();
                }
                $ligados++;
            } catch (OneDriveException $erro) {
                $semPasta[] = $codigo.' ('.$erro->getMessage().')';
            }
        }

        $semPasta = array_values(array_unique($semPasta));
        $duplicadas = array_values(array_unique($duplicadas));

        $this->info(($this->option('simular') ? 'Seriam ligados: ' : 'Ligados: ').$ligados.' · já ligados: '.$jaLigados.' · sem pasta: '.count($semPasta).' · pasta duplicada: '.count($duplicadas));

        if ($semPasta !== []) {
            $this->warn('Sem pasta ou pasta em conflito: '.implode(', ', array_slice($semPasta, 0, 50)));
        }

        if ($duplicadas !== []) {
            $this->warn('Mais de uma pasta com o mesmo código (conferir antes): '.implode(', ', array_slice($duplicadas, 0, 50)));
        }

        return self::SUCCESS;
    }
}

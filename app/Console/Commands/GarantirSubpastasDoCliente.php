<?php

namespace App\Console\Commands;

use App\Models\Contato;
use App\Models\PastaOneDrive;
use App\Services\PastasOneDrive;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Completa as subpastas (Documentos, Financeiro, Contratos e Tarefas) das pastas de clientes que já existem.
 * Pode rodar várias vezes: só cria o que falta.
 */
#[Signature('onedrive:garantir-subpastas')]
#[Description('Cria as subpastas Contratos e Tarefas (e as demais, se faltarem) nas pastas dos clientes existentes')]
class GarantirSubpastasDoCliente extends Command
{
    public function handle(PastasOneDrive $pastas): int
    {
        $ok = 0;
        $falhas = 0;

        PastaOneDrive::query()
            ->where('referencia_type', (new Contato)->getMorphClass())
            ->where('tipo', PastaOneDrive::PRINCIPAL)
            ->orderBy('id')
            ->chunkById(100, function ($principais) use ($pastas, &$ok, &$falhas): void {
                foreach ($principais as $principal) {
                    try {
                        $pastas->garantirSubpastasDoCliente($principal->referencia, ['id' => $principal->item_id]);
                        $ok++;
                    } catch (Throwable $erro) {
                        $falhas++;
                        $this->warn("Pasta {$principal->nome}: {$erro->getMessage()}");
                    }
                }
            });

        $this->info("Clientes verificados: {$ok}. Falhas: {$falhas}.");

        return $falhas === 0 ? self::SUCCESS : self::FAILURE;
    }
}

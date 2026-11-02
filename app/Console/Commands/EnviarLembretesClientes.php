<?php

namespace App\Console\Commands;

use App\Services\LembretesClientes;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Envia os lembretes de 24h a clientes externos (audiências, eventos e atendimentos).
 */
#[Signature('clientes:lembretes')]
#[Description('Envia lembretes de 24h a clientes externos com e-mail cadastrado')]
class EnviarLembretesClientes extends Command
{
    public function handle(LembretesClientes $lembretes): int
    {
        $enviados = $lembretes->enviar();

        $this->info("Lembretes enviados: {$enviados}.");

        return self::SUCCESS;
    }
}

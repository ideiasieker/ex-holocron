<?php

namespace App\Console\Commands;

use App\Services\BackupBanco;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Backup diário do banco para o Drive (agendado às 02h).
 */
#[Signature('backup:executar')]
#[Description('Gera o backup do banco e envia ao Drive da conta do escritório')]
class BackupBancoCommand extends Command
{
    public function handle(BackupBanco $backup): int
    {
        try {
            $nome = $backup->executar();
        } catch (RuntimeException $erro) {
            $this->error('Backup falhou: '.$erro->getMessage());

            return self::FAILURE;
        }

        $this->info("Backup enviado: {$nome}");

        return self::SUCCESS;
    }
}

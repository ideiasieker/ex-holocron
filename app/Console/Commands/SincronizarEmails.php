<?php

namespace App\Console\Commands;

use App\Models\CaixaEmail;
use App\Services\Email\SincronizacaoEmail;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Busca os e-mails novos de todas as caixas ativas (D28). Agendado a cada 5 minutos.
 */
#[Signature('emails:sincronizar')]
#[Description('Busca os e-mails novos das caixas ativas (IMAP)')]
class SincronizarEmails extends Command
{
    public function handle(SincronizacaoEmail $sincronizacao): int
    {
        $total = 0;

        foreach (CaixaEmail::query()->where('ativo', true)->get() as $caixa) {
            $total += $sincronizacao->sincronizarCaixa($caixa);
        }

        $this->info("E-mails novos gravados: {$total}.");

        return self::SUCCESS;
    }
}

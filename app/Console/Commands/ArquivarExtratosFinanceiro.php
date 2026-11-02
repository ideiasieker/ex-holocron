<?php

namespace App\Console\Commands;

use App\Services\ExtratoFinanceiro;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Arquiva no OneDrive os extratos por caixa e os lançamentos do mês anterior (todo dia 1º, automático).
 */
#[Signature('financeiro:extratos {mes? : Mês no formato AAAA-MM (padrão: mês anterior)}')]
#[Description('Gera e arquiva no OneDrive os extratos por caixa e os lançamentos do mês')]
class ArquivarExtratosFinanceiro extends Command
{
    public function handle(ExtratoFinanceiro $extratos): int
    {
        $mes = $this->argument('mes')
            ? Carbon::createFromFormat('Y-m', (string) $this->argument('mes'))->startOfMonth()
            : now()->subMonthNoOverflow()->startOfMonth();

        $enviados = $extratos->arquivarMes($mes);

        $this->info("Extratos de {$mes->format('m/Y')}: {$enviados} arquivo(s) enviado(s) ao OneDrive.");

        return self::SUCCESS;
    }
}

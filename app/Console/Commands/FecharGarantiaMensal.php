<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\GarantiaMensalRateio;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Fecha a garantia mensal de honorário: lança a diferença dos usuários abaixo do piso no mês informado (padrão: mês anterior).
 */
#[Signature('financeiro:fechar-garantia {mes? : Mês no formato AAAA-MM (padrão: mês anterior)}')]
#[Description('Lança a diferença da garantia mensal de honorário de cada usuário abaixo do piso.')]
class FecharGarantiaMensal extends Command
{
    public function handle(GarantiaMensalRateio $garantia): int
    {
        $mes = $this->argument('mes')
            ? Carbon::createFromFormat('Y-m', (string) $this->argument('mes'), 'America/Sao_Paulo')
            : now('America/Sao_Paulo')->subMonthNoOverflow();

        if ($mes === false) {
            $this->error('Informe o mês no formato AAAA-MM.');

            return self::FAILURE;
        }

        $autor = User::query()->where('perfil', 'administrador')->orderBy('id')->first();

        if ($autor === null) {
            $this->error('Não há administrador para registrar os lançamentos.');

            return self::FAILURE;
        }

        $quantidade = $garantia->fechar($mes->startOfMonth(), $autor);
        $this->info("{$quantidade} diferença(s) de garantia lançada(s) para ".$mes->format('m/Y').'.');

        return self::SUCCESS;
    }
}

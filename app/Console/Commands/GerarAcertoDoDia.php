<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\GeracaoDoAcerto;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Lança como "a pagar" as linhas do acerto que vencem hoje (dia do salário, comissões e último dia).
 */
#[Signature('financeiro:gerar-acerto {data? : Data no formato AAAA-MM-DD (padrão: hoje)}')]
#[Description('Gera os lançamentos a pagar do acerto de honorários de cada data de pagamento.')]
class GerarAcertoDoDia extends Command
{
    public function handle(GeracaoDoAcerto $geracao): int
    {
        $dia = $this->argument('data')
            ? Carbon::createFromFormat('Y-m-d', (string) $this->argument('data'), 'America/Sao_Paulo')
            : now('America/Sao_Paulo');

        if ($dia === false) {
            $this->error('Informe a data no formato AAAA-MM-DD.');

            return self::FAILURE;
        }

        $autor = User::query()->where('perfil', 'administrador')->orderBy('id')->first();

        if ($autor === null) {
            $this->error('Não há administrador para registrar os lançamentos.');

            return self::FAILURE;
        }

        $quantidade = $geracao->gerarDoDia($dia->startOfDay(), $autor);
        $this->info("{$quantidade} lançamento(s) a pagar gerado(s) para ".$dia->format('d/m/Y').'.');

        return self::SUCCESS;
    }
}

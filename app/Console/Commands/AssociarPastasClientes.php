<?php

namespace App\Console\Commands;

use App\Services\PastasOneDrive;
use Illuminate\Console\Command;

/**
 * Associa a pasta do OneDrive a cada cliente que tem código de pasta (ex.: N290).
 * Por padrão só mostra o que faria. Com --aplicar, grava as associações.
 */
class AssociarPastasClientes extends Command
{
    protected $signature = 'arquivos:associar-pastas {--aplicar : Grava as associações (sem esta opção, só mostra o resultado)}';

    protected $description = 'Associa a pasta do OneDrive aos clientes com código de pasta';

    public function handle(PastasOneDrive $pastas): int
    {
        $aplicar = (bool) $this->option('aplicar');
        ['contagem' => $contagem, 'linhas' => $linhas] = $pastas->vincularTodosPorCodigo($aplicar);

        $this->table(['Código', 'Cliente', 'Situação'], $linhas);
        $this->line('Resumo: '.json_encode($contagem, JSON_UNESCAPED_UNICODE).($aplicar ? ' (gravado)' : ' (nada gravado; use --aplicar)'));

        return self::SUCCESS;
    }
}

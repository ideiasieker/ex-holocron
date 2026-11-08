<?php

namespace App\Console\Commands;

use App\Models\Contato;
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
        $contagem = ['ok' => 0, 'associar' => 0, 'sem_pasta' => 0, 'erro' => 0];
        $linhas = [];

        Contato::query()->whereNotNull('codigo_pasta')->where('codigo_pasta', '!=', '')->orderBy('id')->chunkById(200, function ($contatos) use ($pastas, $aplicar, &$contagem, &$linhas): void {
            foreach ($contatos as $contato) {
                try {
                    $situacao = $pastas->situacaoAssociacao($contato);

                    if ($situacao === 'associar' && $aplicar) {
                        $pastas->vincularAutomatico($contato);
                        $situacao = 'associada';
                    }

                    $contagem[$situacao === 'associada' ? 'associar' : $situacao]++;
                    $linhas[] = [$contato->codigo_pasta, $contato->nome, $situacao];
                } catch (\Throwable $erro) {
                    $contagem['erro']++;
                    $linhas[] = [$contato->codigo_pasta, $contato->nome, 'erro: '.mb_substr($erro->getMessage(), 0, 60)];
                }
            }
        });

        $this->table(['Código', 'Cliente', 'Situação'], $linhas);
        $this->line('Resumo: '.json_encode($contagem, JSON_UNESCAPED_UNICODE).($aplicar ? ' (gravado)' : ' (nada gravado; use --aplicar)'));

        return self::SUCCESS;
    }
}

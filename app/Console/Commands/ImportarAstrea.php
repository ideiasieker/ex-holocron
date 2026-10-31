<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\ImportadorAstrea;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Importa o backup do Astrea (pastas com os CSVs extraídos), em ordem: o
 * total e depois os diferenciais. Pode rodar de novo: atualiza sem duplicar.
 */
#[Signature('astrea:importar {pastas* : Pastas com os CSVs, em ordem (total, depois diferenciais)} {--usuario-padrao= : E-mail do usuário usado quando um usuário do Astrea não existe no Holocron} {--avisos= : Arquivo para gravar a lista de avisos}')]
#[Description('Importa o backup do Astrea (contatos, processos, tarefas, agenda, publicações e históricos)')]
class ImportarAstrea extends Command
{
    public function handle(ImportadorAstrea $importador): int
    {
        foreach ($this->argument('pastas') as $pasta) {
            if (! is_file($pasta.DIRECTORY_SEPARATOR.'Processos.csv')) {
                $this->error("Não achei Processos.csv em {$pasta}.");

                return self::FAILURE;
            }
        }

        $padrao = null;

        if (filled($this->option('usuario-padrao'))) {
            $padrao = User::query()->where('email', $this->option('usuario-padrao'))->value('id');

            if ($padrao === null) {
                $this->error('Usuário padrão não encontrado.');

                return self::FAILURE;
            }
        }

        $inicio = microtime(true);
        $resultado = $importador->importar($this->argument('pastas'), $padrao, fn (string $texto) => $this->line($texto));

        $this->newLine();
        $this->table(['Item', 'Quantidade'], collect($resultado['contagem'])->map(fn (int $total, string $item): array => [$item, $total])->values()->all());
        $this->info(count($resultado['avisos']).' avisos. Tempo: '.round(microtime(true) - $inicio).'s.');

        if (filled($this->option('avisos'))) {
            file_put_contents($this->option('avisos'), implode(PHP_EOL, $resultado['avisos']).PHP_EOL);
            $this->info('Avisos gravados em '.$this->option('avisos'));
        } else {
            foreach (array_slice($resultado['avisos'], 0, 30) as $aviso) {
                $this->warn($aviso);
            }
        }

        return self::SUCCESS;
    }
}

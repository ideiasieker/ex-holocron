<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Backup do banco do Holocron, enviado ao Drive da conta do escritório.
 * MySQL: mysqldump compactado. SQLite (ambiente local): cópia do arquivo compactada.
 * Não apaga backups antigos: a regra de retenção depende de decisão do escritório.
 */
class BackupBanco
{
    public function __construct(private GoogleWorkspace $google) {}

    /**
     * Gera o backup, envia ao Drive e apaga o arquivo temporário do servidor.
     *
     * @return string nome do arquivo enviado
     */
    public function executar(): string
    {
        $extensao = config('database.default') === 'sqlite' ? 'sqlite.gz' : 'sql.gz';
        $nome = 'holocron-'.now()->format('Y-m-d-His').'.'.$extensao;
        $temporario = storage_path('app/backups/'.$nome);

        if (! is_dir(dirname($temporario))) {
            mkdir(dirname($temporario), 0775, true);
        }

        try {
            $this->gerarArquivo($temporario);

            $conteudo = (string) file_get_contents($temporario);
            $this->google->enviarArquivo($this->google->pastaDeBackup(), $nome, $conteudo, 'application/gzip');

            Log::info('Backup do banco enviado ao Drive', ['arquivo' => $nome, 'tamanho' => strlen($conteudo), 'em' => Carbon::now()->toDateTimeString()]);
        } finally {
            if (is_file($temporario)) {
                unlink($temporario);
            }
        }

        return $nome;
    }

    private function gerarArquivo(string $destino): void
    {
        $conexao = config('database.default');
        $config = config("database.connections.{$conexao}");

        if ($conexao === 'sqlite') {
            $origem = (string) $config['database'];

            if (! is_file($origem)) {
                throw new RuntimeException('Banco SQLite não encontrado para o backup.');
            }

            file_put_contents($destino, gzencode((string) file_get_contents($origem), 6));

            return;
        }

        $comando = [
            config('database.backup_binario', 'mysqldump'),
            '--single-transaction', '--quick', '--routines',
            '--host='.$config['host'], '--port='.($config['port'] ?? 3306),
            '--user='.$config['username'], $config['database'],
        ];

        $processo = new Process($comando, null, ['MYSQL_PWD' => (string) $config['password']], null, 600);
        $processo->run();

        if (! $processo->isSuccessful()) {
            throw new RuntimeException('mysqldump falhou: '.mb_substr($processo->getErrorOutput(), 0, 200));
        }

        file_put_contents($destino, gzencode($processo->getOutput(), 6));
    }
}

<?php

namespace App\Jobs;

use App\Services\EstadoImportacaoAstrea;
use App\Services\ImportadorAstrea;
use FilesystemIterator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Extrai os backups do Astrea enviados pela tela e roda a importação em segundo plano.
 * Ao terminar (com ou sem erro), apaga os zips e os CSVs: são dados de clientes.
 */
class ImportarAstreaJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    public int $tries = 1;

    public int $timeout = 7200;

    /**
     * @param  string  $pasta  pasta do envio, com os zips nomeados na ordem da importação
     */
    public function __construct(public string $pasta) {}

    /**
     * Chamado pela fila quando o job falha de vez, inclusive quando o worker foi reiniciado no meio do trabalho
     * e as tentativas acabaram. Sem isso, o estado ficaria "em andamento" e bloquearia novas importações.
     */
    public function failed(?Throwable $erro): void
    {
        EstadoImportacaoAstrea::gravar([
            'status' => EstadoImportacaoAstrea::ERRO,
            'concluido_em' => now()->toIso8601String(),
            'erro' => 'A importação foi interrompida antes de terminar (o worker reiniciou ou excedeu as tentativas). Refaça o envio.',
        ]);
    }

    public function handle(ImportadorAstrea $importador): void
    {
        EstadoImportacaoAstrea::gravar(['status' => EstadoImportacaoAstrea::EM_ANDAMENTO, 'iniciado_em' => now()->toIso8601String()]);

        try {
            $pastas = $this->extrairBackups();
            $resultado = $importador->importar($pastas, null);

            EstadoImportacaoAstrea::gravar([
                'status' => EstadoImportacaoAstrea::CONCLUIDA,
                'concluido_em' => now()->toIso8601String(),
                'contagem' => $resultado['contagem'],
                'avisos' => count($resultado['avisos']),
                // Textos dos avisos, para conferir na tela (limitados para não crescer sem fim).
                'lista_avisos' => array_slice(array_map('strval', $resultado['avisos']), 0, 1000),
            ]);
        } catch (Throwable $erro) {
            // Mensagem genérica: o erro pode trazer dados de processos.
            EstadoImportacaoAstrea::gravar([
                'status' => EstadoImportacaoAstrea::ERRO,
                'concluido_em' => now()->toIso8601String(),
                'erro' => 'Falha na importação. Veja o log do worker no servidor.',
            ]);

            throw $erro;
        } finally {
            Storage::disk('local')->deleteDirectory('importacoes-astrea/'.basename($this->pasta));
        }
    }

    /**
     * Extrai cada zip, na ordem do nome, e devolve as pastas que têm Processos.csv.
     *
     * @return list<string>
     */
    private function extrairBackups(): array
    {
        $zips = glob($this->pasta.DIRECTORY_SEPARATOR.'*.zip') ?: [];
        sort($zips, SORT_NATURAL);

        if ($zips === []) {
            throw new RuntimeException('Nenhum backup enviado.');
        }

        $pastas = [];

        foreach ($zips as $indice => $zip) {
            $destino = $this->pasta.DIRECTORY_SEPARATOR.'extraido'.DIRECTORY_SEPARATOR.($indice + 1);
            mkdir($destino, 0700, true);

            $arquivo = new ZipArchive;
            if ($arquivo->open($zip) !== true || ! $arquivo->extractTo($destino)) {
                throw new RuntimeException('Não consegui abrir um dos zips do Astrea.');
            }
            $arquivo->close();

            array_push($pastas, ...$this->pastasComProcessos($destino));
        }

        if ($pastas === []) {
            throw new RuntimeException('Não achei Processos.csv nos zips enviados.');
        }

        return $pastas;
    }

    /**
     * @return list<string>
     */
    private function pastasComProcessos(string $raiz): array
    {
        $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz, FilesystemIterator::SKIP_DOTS));
        $pastas = [];

        foreach ($iterador as $arquivo) {
            if ($arquivo->getFilename() === 'Processos.csv') {
                $pastas[] = $arquivo->getPath();
            }
        }

        sort($pastas, SORT_NATURAL);

        return $pastas;
    }
}

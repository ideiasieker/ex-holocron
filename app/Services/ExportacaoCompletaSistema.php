<?php

namespace App\Services;

use FilesystemIterator;
use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

/**
 * Exportação completa do Holocron, para instalar em outro servidor ou testar localmente.
 *
 * O zip tem quatro partes:
 *  - banco/: um .jsonl por tabela e o manifesto com as contagens (o mesmo formato da exportação do banco);
 *  - codigo/: o código do sistema (sem dependências, builds nem arquivos gerados);
 *  - armazenamento/: os arquivos guardados pelo sistema (fotos etc.), sem os backups do Astrea;
 *  - configuracao/.env: as configurações e segredos deste ambiente.
 *
 * ATENÇÃO: o zip contém dados de clientes e senhas. Guarde no seu computador; não envie por canais
 * abertos nem coloque no repositório.
 */
class ExportacaoCompletaSistema
{
    /** Pastas do código que entram no zip. */
    private const PASTAS_CODIGO = ['app', 'bootstrap', 'config', 'database', 'docs', 'lang', 'public', 'resources', 'routes', 'tests'];

    /** Arquivos avulsos da raiz do projeto. */
    private const ARQUIVOS_CODIGO = [
        'artisan', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json', 'phpunit.xml',
        'vite.config.js', 'Dockerfile', 'README.md', 'CLAUDE.md', 'AGENTS.md', 'boost.json', '.env.example', '.npmrc',
    ];

    /** Caminhos que nunca entram (gerados ou sensíveis demais para o código). */
    private const IGNORADOS = ['public/storage', 'public/build', 'bootstrap/cache', 'storage/app/private/importacoes-astrea'];

    /**
     * Gera o zip e devolve o caminho do arquivo temporário (apagado após o download).
     */
    public function gerar(BancoHolocron $banco): string
    {
        $pasta = storage_path('app/exportacoes-temporarias');
        if (! is_dir($pasta)) {
            mkdir($pasta, 0700, true);
        }

        $caminho = $pasta.DIRECTORY_SEPARATOR.'holocron-completo-'.now()->format('Y-m-d-His').'-'.Str::random(6).'.zip';

        $zip = new ZipArchive;
        if ($zip->open($caminho, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Não consegui criar o arquivo da exportação completa.');
        }

        // 1) Banco: reaproveita a exportação existente e copia as entradas para dentro do zip.
        $bancoZip = $banco->exportar();
        $origem = new ZipArchive;
        if ($origem->open($bancoZip) === true) {
            for ($i = 0; $i < $origem->numFiles; $i++) {
                $nome = $origem->getNameIndex($i);
                $zip->addFromString('banco/'.$nome, $origem->getFromIndex($i));
            }
            $origem->close();
        }
        @unlink($bancoZip);

        // 2) Código do sistema.
        $base = base_path();
        foreach (self::PASTAS_CODIGO as $pasta) {
            $this->adicionarPasta($zip, $base, $pasta, 'codigo');
        }
        foreach (self::ARQUIVOS_CODIGO as $arquivo) {
            if (is_file($base.DIRECTORY_SEPARATOR.$arquivo)) {
                $zip->addFile($base.DIRECTORY_SEPARATOR.$arquivo, 'codigo/'.$arquivo);
            }
        }

        // 3) Arquivos do armazenamento (privado e público).
        $armazenamento = storage_path('app');
        foreach (['private', 'public'] as $disco) {
            $this->adicionarPasta($zip, $armazenamento, $disco, 'armazenamento/app');
        }

        // 4) Configuração deste ambiente.
        if (is_file(base_path('.env'))) {
            $zip->addFile(base_path('.env'), 'configuracao/.env');
        }

        $zip->addFromString('LEIA-ME.txt', $this->leiaMe());
        $zip->close();

        return $caminho;
    }

    /**
     * Adiciona uma pasta ao zip. Os caminhos ficam relativos à raiz indicada, prefixados pelo destino.
     */
    private function adicionarPasta(ZipArchive $zip, string $raiz, string $pasta, string $destino): void
    {
        $origem = $raiz.DIRECTORY_SEPARATOR.$pasta;
        if (! is_dir($origem)) {
            return;
        }

        $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($origem, FilesystemIterator::SKIP_DOTS));
        foreach ($iterador as $arquivo) {
            if (! $arquivo->isFile()) {
                continue;
            }

            $relativo = str_replace(DIRECTORY_SEPARATOR, '/', substr($arquivo->getPathname(), strlen($raiz) + 1));

            if ($this->ignorado($relativo)) {
                continue;
            }

            $zip->addFile($arquivo->getPathname(), $destino.'/'.$relativo);
        }
    }

    private function ignorado(string $relativo): bool
    {
        foreach (self::IGNORADOS as $caminho) {
            if ($relativo === $caminho || str_starts_with($relativo, $caminho.'/')) {
                return true;
            }
        }

        return false;
    }

    private function leiaMe(): string
    {
        return implode("\n", [
            'Exportação completa do Holocron',
            '==============================',
            '',
            'Conteúdo:',
            '- banco/: um arquivo .jsonl por tabela, uma linha por registro, e manifesto.json com as contagens.',
            '- codigo/: código do sistema. Para rodar: composer install, npm ci, npm run build,',
            '  copiar configuracao/.env para a raiz, php artisan key:generate só se for um banco novo,',
            '  e importar as tabelas de banco/ no banco MySQL.',
            '- armazenamento/app/: arquivos guardados pelo sistema (fotos etc.).',
            '- configuracao/.env: configurações e segredos deste ambiente.',
            '',
            'ATENÇÃO: este arquivo contém dados de clientes e senhas. Guarde em local seguro.',
            'Não envie por canais abertos e não coloque no repositório.',
            '',
        ]);
    }
}

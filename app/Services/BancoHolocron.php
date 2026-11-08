<?php

namespace App\Services;

use App\Enums\SituacaoPrazo;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Exporta o banco do Holocron e limpa os dados do escritório.
 *
 * A limpeza apaga os dados (processos, contatos, financeiro, agenda, e-mails, importações...)
 * e os usuários, menos a conta de quem executa. Não apaga configurações, integrações nem
 * catálogos: conexões do OneDrive e do Google, e-mail, modelos, dados do escritório,
 * permissões, áreas e qualificações continuam como estão.
 *
 * Tabela nova que não estiver nas listas abaixo entra na limpeza.
 */
class BancoHolocron
{
    /** Infraestrutura do Laravel: não entra na exportação nem na limpeza. */
    public const INFRAESTRUTURA = [
        'migrations', 'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens',
    ];

    /** Configurações e catálogos: exportados, mas não apagados pela limpeza. */
    public const CONFIGURACOES = [
        'permissoes_perfil', 'permissoes_usuario', 'usuario_perfis', 'usuario_areas', 'areas', 'classes_processuais', 'qualificacoes', 'tratamentos', 'categorias_lancamento',
        'feriados', 'modelos_documento', 'escritorio_dados', 'palavras_seguranca', 'preferencias_visuais',
        'conexoes_google', 'conexoes_onedrive', 'configuracoes_email', 'disparos_configuracoes', 'disparos_modelos',
        'integracoes_coleta', 'caixas_email', 'enderecos_email',
    ];

    /**
     * Contas que a limpeza nunca apaga, além da conta de quem executa. O importador
     * do Astrea reconhece essas contas pelo e-mail e não as recria.
     */
    public const USUARIOS_PROTEGIDOS = ['tomas@djuricadvocacia.com'];

    /**
     * Tabelas com registros do sistema (criados pelas migrações) e a coluna que os marca.
     * Esses registros nunca são apagados: a exportação os deixa de fora e a limpeza os mantém.
     */
    public const DADOS_DO_SISTEMA = ['estados_prazo' => 'codigo'];

    /**
     * Consulta só dos registros de dados da tabela (sem os registros do sistema).
     */
    public static function consultaDeDados(string $tabela): Builder
    {
        $consulta = DB::table($tabela);

        if (isset(self::DADOS_DO_SISTEMA[$tabela])) {
            $consulta->whereNull(self::DADOS_DO_SISTEMA[$tabela]);
        }

        return $consulta;
    }

    /**
     * Apaga os registros de dados da tabela. Registros do sistema ficam.
     */
    public static function esvaziar(string $tabela): void
    {
        if (isset(self::DADOS_DO_SISTEMA[$tabela])) {
            self::consultaDeDados($tabela)->delete();

            return;
        }

        DB::table($tabela)->truncate();
    }

    /**
     * Garante os estados de prazo do sistema (Aberto, Cumprido...). A agenda e os
     * prazos dependem deles; se faltarem, a tela inicial dá erro.
     */
    public static function restaurarDadosDoSistema(): void
    {
        $agora = now();

        foreach (SituacaoPrazo::cases() as $situacao) {
            DB::table('estados_prazo')->insertOrIgnore([
                'codigo' => $situacao->value,
                'nome' => $situacao->rotulo(),
                'nome_busca' => $situacao->value,
                'ativo' => true,
                'created_at' => $agora,
                'updated_at' => $agora,
            ]);
        }
    }

    /**
     * Todas as tabelas do Holocron que entram na exportação.
     *
     * @return list<string>
     */
    public function tabelasExportaveis(): array
    {
        return collect(Schema::getTableListing())
            ->map(fn (string $tabela): string => $this->semPrefixo($tabela))
            ->reject(fn (string $tabela): bool => in_array($tabela, self::INFRAESTRUTURA, true))
            ->values()
            ->all();
    }

    /**
     * Tabelas que a limpeza apaga (exportáveis menos configurações e catálogos).
     *
     * @return list<string>
     */
    public function tabelasLimpaveis(): array
    {
        return array_values(array_filter(
            $this->tabelasExportaveis(),
            fn (string $tabela): bool => ! in_array($tabela, self::CONFIGURACOES, true) && $tabela !== 'users',
        ));
    }

    /**
     * Gera um zip com um arquivo .jsonl por tabela (uma linha por registro) e um manifesto.
     * Retorna o caminho do zip, em storage privado. Quem chama apaga depois do envio.
     */
    public function exportar(?string $area = null): string
    {
        $raiz = Storage::disk('local')->path('exportacoes');
        $pasta = $raiz.DIRECTORY_SEPARATOR.'tmp-'.Str::uuid();
        $caminho = $raiz.DIRECTORY_SEPARATOR.($area === null ? 'holocron-banco-' : 'holocron-area-'.$area.'-').now()->format('Ymd-His').'.zip';

        if (! is_dir($pasta) && ! mkdir($pasta, 0700, true) && ! is_dir($pasta)) {
            throw new \RuntimeException('Não consegui criar a pasta da exportação.');
        }

        $manifesto = ['area' => $area ?? 'banco-completo', 'gerado_em' => now()->toIso8601String(), 'formato' => 'jsonl por tabela', 'tabelas' => []];
        $arquivos = [];

        foreach ($area === null ? $this->tabelasExportaveis() : AreasHolocron::tabelasDaArea($area) as $tabela) {
            $arquivo = $pasta.DIRECTORY_SEPARATOR.$tabela.'.jsonl';
            $handle = fopen($arquivo, 'w');
            $total = 0;

            foreach (self::consultaDeDados($tabela)->cursor() as $linha) {
                fwrite($handle, json_encode((array) $linha, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)."\n");
                $total++;
            }

            fclose($handle);
            $arquivos[$tabela.'.jsonl'] = $arquivo;
            $manifesto['tabelas'][$tabela] = $total;
        }

        $manifestoArquivo = $pasta.DIRECTORY_SEPARATOR.'manifesto.json';
        file_put_contents($manifestoArquivo, json_encode($manifesto, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $arquivos['manifesto.json'] = $manifestoArquivo;

        $zip = new ZipArchive;
        if ($zip->open($caminho, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Não consegui criar o arquivo da exportação.');
        }

        foreach ($arquivos as $nome => $arquivo) {
            $zip->addFile($arquivo, $nome);
        }

        $zip->close();

        foreach ($arquivos as $arquivo) {
            @unlink($arquivo);
        }
        @rmdir($pasta);

        return $caminho;
    }

    /**
     * Apaga os dados e os usuários, menos a conta informada. Retorna a quantidade
     * de registros apagados por tabela.
     *
     * @return array<string, int>
     */
    public function limpar(User $manter): array
    {
        $contagens = [];

        Schema::disableForeignKeyConstraints();

        try {
            foreach ($this->tabelasLimpaveis() as $tabela) {
                $contagens[$tabela] = self::consultaDeDados($tabela)->count();
                self::esvaziar($tabela);
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        self::restaurarDadosDoSistema();

        // Com as tabelas de dados vazias, apagar os usuários faz as ligações de
        // configurações (conectado_por, criado_por, user_id) seguirem a regra da chave.
        $manterIds = DB::table('users')
            ->whereIn(DB::raw('lower(email)'), array_map('mb_strtolower', self::USUARIOS_PROTEGIDOS))
            ->pluck('id')
            ->push($manter->id)
            ->unique()
            ->values()
            ->all();

        $apagar = DB::table('users')->whereNotIn('id', $manterIds);
        $contagens['users'] = $apagar->count();
        $apagar->delete();

        return $contagens;
    }

    /** Nome da tabela sem o prefixo do banco (o MySQL pode devolver o nome qualificado). */
    private function semPrefixo(string $tabela): string
    {
        $partes = explode('.', $tabela);

        return end($partes);
    }
}

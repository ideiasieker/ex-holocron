<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Confere no banco real que o usuário de auditoria não pode alterar nem
 * apagar registros (contexto v0.2, seção 7.6).
 */
#[Signature('auditoria:verificar-permissoes')]
#[Description('Confere que o usuário do banco de auditoria não tem UPDATE nem DELETE')]
class VerificarPermissoesAuditoria extends Command
{
    /**
     * Permissões que nunca podem existir no banco de auditoria.
     *
     * @var list<string>
     */
    public const PROIBIDAS = ['ALL PRIVILEGES', 'UPDATE', 'DELETE', 'DROP'];

    /**
     * Permissões aceitas só durante uma migração de auditoria.
     *
     * @var list<string>
     */
    public const TEMPORARIAS = ['CREATE', 'ALTER'];

    public function handle(): int
    {
        $banco = (string) config('database.connections.auditoria.database');

        $linhas = collect(DB::connection('auditoria')->select('SHOW GRANTS'))
            ->map(fn (object $linha): string => (string) array_values((array) $linha)[0])
            ->all();

        $permissoes = self::permissoesNoBanco($linhas, $banco);

        $this->line('Permissões em '.$banco.': '.implode(', ', $permissoes));

        $proibidas = array_values(array_intersect($permissoes, self::PROIBIDAS));
        $temporarias = array_values(array_intersect($permissoes, self::TEMPORARIAS));

        if ($temporarias !== []) {
            $this->warn('Permissões que só devem existir durante migração: '.implode(', ', $temporarias));
        }

        if ($proibidas !== []) {
            $this->error('Permissões proibidas no banco de auditoria: '.implode(', ', $proibidas));

            return self::FAILURE;
        }

        $this->info('OK: o usuário de auditoria não altera nem apaga registros.');

        return self::SUCCESS;
    }

    /**
     * Extrai as permissões concedidas sobre o banco de auditoria, a partir
     * das linhas do SHOW GRANTS (MySQL e MariaDB).
     *
     * @param  list<string>  $linhas
     * @return list<string>
     */
    public static function permissoesNoBanco(array $linhas, string $banco): array
    {
        $permissoes = [];

        foreach ($linhas as $linha) {
            if (! preg_match('/^GRANT (.+?) ON (\S+) TO /i', $linha, $partes)) {
                continue;
            }

            $alvo = str_replace(['`', '"'], '', $partes[2]);

            if ($alvo !== '*.*' && $alvo !== $banco.'.*' && ! str_starts_with($alvo, $banco.'.')) {
                continue;
            }

            foreach (explode(',', $partes[1]) as $permissao) {
                $permissoes[] = strtoupper(trim($permissao));
            }
        }

        return array_values(array_unique(array_diff($permissoes, ['USAGE'])));
    }
}

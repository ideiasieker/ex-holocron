<?php

namespace Tests\Unit;

use App\Console\Commands\VerificarPermissoesAuditoria;
use PHPUnit\Framework\TestCase;

class PermissoesAuditoriaTest extends TestCase
{
    private const BANCO = 'u609769901_auditholocron';

    public function test_le_permissoes_do_mariadb_da_hostinger(): void
    {
        $linhas = [
            'GRANT USAGE ON *.* TO `u609769901_log_auditoria`@`177.153.20.49` IDENTIFIED BY PASSWORD \'*HASH\'',
            'GRANT SELECT, INSERT, INDEX, DELETE HISTORY ON `u609769901_auditholocron`.* TO `u609769901_log_auditoria`@`177.153.20.49`',
            'GRANT SELECT, UPDATE ON `outro_banco`.* TO `u609769901_log_auditoria`@`177.153.20.49`',
        ];

        $this->assertSame(
            ['SELECT', 'INSERT', 'INDEX', 'DELETE HISTORY'],
            VerificarPermissoesAuditoria::permissoesNoBanco($linhas, self::BANCO),
        );
    }

    public function test_detecta_update_delete_e_all_privileges(): void
    {
        $linhas = [
            'GRANT ALL PRIVILEGES ON `u609769901_auditholocron`.* TO `usuario`@`%`',
            'GRANT UPDATE, DELETE ON `u609769901_auditholocron`.`logs_auditoria` TO `usuario`@`%`',
        ];

        $permissoes = VerificarPermissoesAuditoria::permissoesNoBanco($linhas, self::BANCO);

        $this->assertSame(
            ['ALL PRIVILEGES', 'UPDATE', 'DELETE'],
            array_values(array_intersect($permissoes, VerificarPermissoesAuditoria::PROIBIDAS)),
        );
    }

    public function test_delete_history_nao_e_confundido_com_delete(): void
    {
        $linhas = ['GRANT SELECT, INSERT, DELETE HISTORY ON `u609769901_auditholocron`.* TO `u`@`h`'];

        $permissoes = VerificarPermissoesAuditoria::permissoesNoBanco($linhas, self::BANCO);

        $this->assertSame([], array_values(array_intersect($permissoes, VerificarPermissoesAuditoria::PROIBIDAS)));
    }
}

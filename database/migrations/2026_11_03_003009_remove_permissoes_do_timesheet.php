<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Remove as permissões gravadas do módulo Timesheet, que deixou de existir no sistema.
 * Sem isso, a tela não abre (o enum de módulos não reconhece o valor antigo).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissoes_perfil')->where('modulo', 'timesheet')->delete();
    }

    public function down(): void
    {
        // Módulo removido: não há o que restaurar.
    }
};

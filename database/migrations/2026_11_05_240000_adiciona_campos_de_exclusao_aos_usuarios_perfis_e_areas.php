<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Convenção do projeto: toda tabela tem os campos de exclusão (soft delete com auditoria).
 */
return new class extends Migration
{
    private const TABELAS = ['usuario_perfis', 'usuario_areas'];

    public function up(): void
    {
        foreach (self::TABELAS as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->camposExclusao();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABELAS as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->dropColumn(['deleted_at', 'excluido_por', 'excluido_em', 'motivo_exclusao']);
            });
        }
    }
};

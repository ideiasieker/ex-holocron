<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Convenções do Holocron na tabela nativa users: código público (D01),
 * campos de exclusão, situação ativo/inativo e nome normalizado para busca.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->uuid('codigo_publico')->nullable()->after('id');
            $table->string('name_busca')->nullable()->index()->after('name');
            $table->boolean('ativo')->default(true)->after('password');
            $table->camposExclusao();
        });

        // Usuários já existentes recebem código público antes de virar obrigatório.
        DB::table('users')->whereNull('codigo_publico')->orderBy('id')->each(function (object $usuario): void {
            DB::table('users')->where('id', $usuario->id)->update(['codigo_publico' => (string) Str::uuid()]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->uuid('codigo_publico')->nullable(false)->change();
            $table->unique('codigo_publico');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['excluido_por']);
            $table->dropUnique(['codigo_publico']);
            $table->dropIndex(['name_busca']);
            $table->dropColumn([
                'codigo_publico', 'name_busca', 'ativo',
                'deleted_at', 'excluido_por', 'excluido_em', 'motivo_exclusao',
            ]);
        });
    }
};

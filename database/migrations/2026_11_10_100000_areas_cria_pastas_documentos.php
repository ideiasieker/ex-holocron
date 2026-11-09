<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Só as áreas marcadas criam as pastas de documentos do cliente (Documentos, Financeiro, Contratos, Tarefas).
 * Começa ligado para N - NOVOS e CR - CRIMINAL; áreas novas começam desligadas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->boolean('cria_pastas_documentos')->default(false);
        });

        DB::table('areas')
            ->whereIn(DB::raw('LOWER(pasta_nome)'), ['n - novos', 'cr - criminal'])
            ->update(['cria_pastas_documentos' => true]);
    }

    public function down(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->dropColumn('cria_pastas_documentos');
        });
    }
};

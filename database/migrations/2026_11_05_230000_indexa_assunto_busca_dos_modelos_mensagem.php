<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Índice da coluna de busca do assunto dos modelos de mensagem (regra: toda coluna de busca tem índice).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modelos_mensagem', function (Blueprint $table) {
            $table->index('assunto_busca');
        });
    }

    public function down(): void
    {
        Schema::table('modelos_mensagem', function (Blueprint $table) {
            $table->dropIndex(['assunto_busca']);
        });
    }
};

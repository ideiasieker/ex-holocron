<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Seções escolhidas em cada resumo (agenda, audiências, tarefas, publicações). Vazio = padrão do catálogo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('disparos_configuracoes', function (Blueprint $table) {
            $table->json('secoes')->nullable()->after('corpo');
        });
    }

    public function down(): void
    {
        Schema::table('disparos_configuracoes', function (Blueprint $table) {
            $table->dropColumn('secoes');
        });
    }
};

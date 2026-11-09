<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aparência do resumo: título de cada seção (rotulos). Vazio = título padrão do catálogo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('disparos_configuracoes', function (Blueprint $table) {
            $table->json('aparencia')->nullable()->after('secoes');
        });
    }

    public function down(): void
    {
        Schema::table('disparos_configuracoes', function (Blueprint $table) {
            $table->dropColumn('aparencia');
        });
    }
};

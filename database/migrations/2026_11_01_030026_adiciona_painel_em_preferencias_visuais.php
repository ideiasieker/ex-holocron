<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tela inicial de cada usuário: ordem e visibilidade dos blocos. Nulo = ordem padrão.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('preferencias_visuais', function (Blueprint $table) {
            $table->json('painel')->nullable()->after('cores');
        });
    }

    public function down(): void
    {
        Schema::table('preferencias_visuais', function (Blueprint $table) {
            $table->dropColumn('painel');
        });
    }
};

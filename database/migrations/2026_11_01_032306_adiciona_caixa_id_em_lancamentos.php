<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Caixa de origem do lançamento. Nulo nos lançamentos anteriores, até o administrador atribuir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lancamentos', function (Blueprint $table) {
            $table->foreignId('caixa_id')->nullable()->after('area_id')->constrained('caixas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lancamentos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('caixa_id');
        });
    }
};

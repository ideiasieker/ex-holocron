<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Coluna sem uso (sobra do agente de sugestão de prazos removido).
     */
    public function up(): void
    {
        Schema::table('publicacoes', function (Blueprint $table): void {
            $table->dropColumn('tribunal_para_feriados');
        });
    }

    public function down(): void
    {
        Schema::table('publicacoes', function (Blueprint $table): void {
            $table->string('tribunal_para_feriados', 30)->nullable()->after('tribunal');
        });
    }
};

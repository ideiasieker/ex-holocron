<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * O processo não guarda polo (decisão de 07/11/2026, etapa 22). O lado do cliente vem da qualificação.
     */
    public function up(): void
    {
        Schema::table('processo_contato', function (Blueprint $tabela): void {
            $tabela->dropColumn('polo');
        });
    }

    public function down(): void
    {
        Schema::table('processo_contato', function (Blueprint $tabela): void {
            $tabela->string('polo', 20)->nullable();
        });
    }
};

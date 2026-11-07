<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cada versão do prazo guarda a lista de responsáveis, não só o primeiro (etapa 23).
     */
    public function up(): void
    {
        Schema::table('prazo_historico', function (Blueprint $tabela): void {
            $tabela->json('responsaveis_ids')->nullable()->after('responsavel_id');
        });
    }

    public function down(): void
    {
        Schema::table('prazo_historico', function (Blueprint $tabela): void {
            $tabela->dropColumn('responsaveis_ids');
        });
    }
};

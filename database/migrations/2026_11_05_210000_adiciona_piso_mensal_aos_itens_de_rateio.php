<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Garantia de honorário mínimo mensal por usuário, com o caixa que paga a diferença (pedido de 05/11/2026).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('regras_rateio_itens', function (Blueprint $table) {
            $table->decimal('piso_mensal', 14, 2)->nullable();
            $table->foreignId('caixa_piso_id')->nullable()->constrained('caixas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('regras_rateio_itens', function (Blueprint $table) {
            $table->dropConstrainedForeignId('caixa_piso_id');
            $table->dropColumn('piso_mensal');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Baixa parcial (valor já pago) e forma de pagamento de cada lançamento (pedido de 05/11/2026).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lancamentos', function (Blueprint $table) {
            $table->decimal('valor_pago', 14, 2)->default(0);
            $table->foreignId('forma_pagamento_id')->nullable()->constrained('formas_pagamento')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lancamentos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('forma_pagamento_id');
            $table->dropColumn('valor_pago');
        });
    }
};

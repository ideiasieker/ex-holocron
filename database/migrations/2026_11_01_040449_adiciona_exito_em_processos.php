<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Honorário de êxito do processo: percentual fixo, valor executado e data do mandado de pagamento.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('processos', function (Blueprint $table) {
            $table->decimal('percentual_exito', 5, 2)->nullable()->after('situacao');
            $table->decimal('valor_executado', 14, 2)->nullable()->after('percentual_exito');
            $table->date('mandado_pagamento_em')->nullable()->after('valor_executado');
        });
    }

    public function down(): void
    {
        Schema::table('processos', function (Blueprint $table) {
            $table->dropColumn(['percentual_exito', 'valor_executado', 'mandado_pagamento_em']);
        });
    }
};

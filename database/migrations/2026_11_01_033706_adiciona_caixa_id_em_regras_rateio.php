<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Regra de rateio por caixa (escopo "caixa"): aplica-se aos lançamentos desse caixa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('regras_rateio', function (Blueprint $table) {
            $table->foreignId('caixa_id')->nullable()->after('area_id')->constrained('caixas')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('regras_rateio', function (Blueprint $table) {
            $table->dropConstrainedForeignId('caixa_id');
        });
    }
};

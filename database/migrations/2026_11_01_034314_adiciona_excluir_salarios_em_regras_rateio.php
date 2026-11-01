<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A regra pode excluir os lançamentos de salário da base de cálculo (ex.: percentual sobre o faturamento menos salários).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('regras_rateio', function (Blueprint $table) {
            $table->boolean('excluir_salarios')->default(false)->after('caixa_id');
        });
    }

    public function down(): void
    {
        Schema::table('regras_rateio', function (Blueprint $table) {
            $table->dropColumn('excluir_salarios');
        });
    }
};

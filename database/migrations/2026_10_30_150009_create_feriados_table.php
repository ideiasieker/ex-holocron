<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dias sem expediente: feriados, suspensões de expediente por portaria e
 * recessos, base do cálculo de prazos em dias úteis (modelo de dados 1.0,
 * seção 3.5 e observação técnica).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feriados', function (Blueprint $table) {
            $table->id();
            $table->date('data')->index();
            $table->string('tipo', 20)->default('feriado');
            $table->string('abrangencia', 20);
            $table->char('uf', 2)->nullable();
            $table->string('municipio')->nullable();
            $table->string('tribunal', 30)->nullable();
            $table->string('descricao');
            $table->string('ato_normativo')->nullable();
            $table->timestamps();
            $table->camposExclusao();

            $table->index(['abrangencia', 'uf', 'tribunal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feriados');
    }
};

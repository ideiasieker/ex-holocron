<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * De-para da importação de sistemas antigos (Astrea): o código do registro lá
 * e o registro criado aqui. Torna a importação repetível (o backup
 * diferencial atualiza em vez de duplicar).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('importacoes_externas', function (Blueprint $table) {
            $table->id();
            $table->string('origem', 20);
            $table->string('entidade', 30);
            $table->string('codigo_externo', 40);
            $table->nullableMorphs('referencia');
            $table->json('dados')->nullable();
            $table->timestamps();
            $table->camposExclusao();
            $table->unique(['origem', 'entidade', 'codigo_externo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('importacoes_externas');
    }
};

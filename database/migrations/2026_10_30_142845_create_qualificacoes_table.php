<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Qualificação do contato no vínculo com caso ou processo: cliente, parte
 * contrária, testemunha etc. Lista editável pelo administrador (D-61, D37).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qualificacoes', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 80);
            $table->string('nome_busca', 80)->unique();
            $table->string('polo', 20)->nullable();
            $table->boolean('representa_cliente')->default(false);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qualificacoes');
    }
};

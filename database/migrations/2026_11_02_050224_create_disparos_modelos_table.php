<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modelos de e-mail criados pelo administrador, disparados automaticamente por data (gatilho).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disparos_modelos', function (Blueprint $table) {
            $table->id();
            $table->uuid('codigo_publico')->unique();
            $table->string('nome', 120);
            $table->string('gatilho', 40);
            $table->boolean('ativo')->default(false);
            $table->unsignedInteger('antecedencia_horas')->default(24);
            $table->json('destinatarios')->nullable();
            $table->string('assunto', 255);
            $table->text('corpo');
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disparos_modelos');
    }
};

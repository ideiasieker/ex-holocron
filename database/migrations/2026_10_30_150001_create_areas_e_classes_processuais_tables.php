<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catálogos do processo: áreas do direito e classes processuais
 * (modelo de dados 1.0, seções 2.1 e 2.2). Editáveis pelo administrador (D38).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 80);
            $table->string('nome_busca', 80)->unique();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::create('classes_processuais', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('nome_busca')->index();
            $table->string('codigo_cnj', 20)->nullable()->unique();
            $table->string('tipo', 20);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classes_processuais');
        Schema::dropIfExists('areas');
    }
};

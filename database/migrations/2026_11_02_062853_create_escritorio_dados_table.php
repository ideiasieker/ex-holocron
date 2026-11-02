<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dados do escritório usados nos modelos de documento (grupo Escritório). Uma única linha.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('escritorio_dados', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 255)->nullable();
            $table->string('endereco', 255)->nullable();
            $table->string('telefone', 40)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('oab', 40)->nullable();
            $table->string('advogado_responsavel', 255)->nullable();
            $table->string('banco', 255)->nullable();
            $table->string('pix', 255)->nullable();
            $table->camposExclusao();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('escritorio_dados');
    }
};

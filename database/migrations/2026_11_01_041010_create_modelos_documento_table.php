<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modelos do escritório (.docx no OneDrive, com campos entre chaves). Cadastrados pelo administrador.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modelos_documento', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 120);
            $table->string('tipo', 20)->default('contrato');
            $table->string('item_onedrive_id', 255);
            $table->string('nome_arquivo', 255)->nullable();
            $table->boolean('ativo')->default(true);
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modelos_documento');
    }
};

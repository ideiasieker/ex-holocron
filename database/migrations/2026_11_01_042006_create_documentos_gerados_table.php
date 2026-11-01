<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Documentos gerados a partir de um modelo: o .docx e o .pdf na pasta "Contratos" do cliente, no OneDrive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documentos_gerados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contrato_id')->constrained('contratos')->cascadeOnDelete();
            $table->foreignId('modelo_id')->nullable()->constrained('modelos_documento')->nullOnDelete();
            $table->string('nome', 255);
            $table->string('docx_item_id', 255);
            $table->string('pdf_item_id', 255)->nullable();
            $table->string('web_url', 2048)->nullable();
            $table->foreignId('gerado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos_gerados');
    }
};

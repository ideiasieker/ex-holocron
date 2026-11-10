<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prévia guardada no contrato (não mais na sessão) e dia fixo de vencimento das parcelas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contratos', function (Blueprint $table) {
            $table->foreignId('previa_modelo_id')->nullable()->constrained('modelos_documento')->nullOnDelete();
            $table->string('previa_nome', 255)->nullable();
            $table->string('previa_docx_item_id', 64)->nullable();
            $table->string('previa_pdf_item_id', 64)->nullable();
            $table->string('previa_pdf_web_url', 500)->nullable();
            $table->unsignedTinyInteger('dia_vencimento')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('contratos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('previa_modelo_id');
            $table->dropColumn(['previa_nome', 'previa_docx_item_id', 'previa_pdf_item_id', 'previa_pdf_web_url', 'dia_vencimento']);
        });
    }
};

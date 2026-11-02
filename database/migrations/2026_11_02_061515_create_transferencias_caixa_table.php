<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Transferência entre caixas. Só conta nos saldos depois de aprovada pelo administrador.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transferencias_caixa', function (Blueprint $table) {
            $table->id();
            $table->codigoPublico();
            $table->foreignId('caixa_origem_id')->constrained('caixas');
            $table->foreignId('caixa_destino_id')->constrained('caixas');
            $table->decimal('valor', 12, 2);
            $table->date('data');
            $table->string('descricao', 255);
            $table->string('situacao', 20)->default('pendente');
            $table->foreignId('solicitado_por')->constrained('users');
            $table->foreignId('decidido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decidido_em')->nullable();
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transferencias_caixa');
    }
};

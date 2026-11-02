<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Configuração de cada tipo de e-mail automático (lembretes, resumos, avisos). Sem linha, vale o padrão do catálogo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disparos_configuracoes', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 60)->unique();
            $table->boolean('ativo')->default(false);
            $table->json('destinatarios')->nullable();
            $table->unsignedInteger('antecedencia_horas')->nullable();
            $table->string('assunto', 255)->nullable();
            $table->text('corpo')->nullable();
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disparos_configuracoes');
    }
};

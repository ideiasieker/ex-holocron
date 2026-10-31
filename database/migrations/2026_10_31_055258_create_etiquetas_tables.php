<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Etiquetas (especificação 8.1, filtros da Agenda; decisão do administrador
 * em 31/10/2026): marcadores livres em eventos, tarefas e processos. Prazos e
 * audiências usam as etiquetas do processo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etiquetas', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 60);
            $table->string('nome_busca', 60)->unique();
            $table->boolean('ativo')->default(true);
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::create('etiquetaveis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etiqueta_id')->constrained('etiquetas')->cascadeOnDelete();
            $table->morphs('etiquetavel');
            $table->timestamps();

            $table->unique(['etiqueta_id', 'etiquetavel_type', 'etiquetavel_id'], 'etiquetaveis_unico');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etiquetaveis');
        Schema::dropIfExists('etiquetas');
    }
};

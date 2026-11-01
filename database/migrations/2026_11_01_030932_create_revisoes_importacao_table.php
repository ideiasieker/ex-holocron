<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Revisão, pelo administrador, de cada registro importado do Astrea (aprovado ou para revisar).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revisoes_importacao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('importacao_externa_id')->unique()->constrained('importacoes_externas')->cascadeOnDelete();
            $table->string('status', 20)->default('pendente')->index();
            $table->text('observacao')->nullable();
            $table->foreignId('aprovado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('aprovado_em')->nullable();
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revisoes_importacao');
    }
};

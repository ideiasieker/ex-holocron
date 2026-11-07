<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('consulta_processual_registros', function (Blueprint $table) {
            $table->id();
            $table->uuid('codigo_publico')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->json('tipos');
            $table->json('parametros');
            $table->string('status', 20)->default('pendente');
            $table->json('itens');
            $table->timestamp('concluida_em')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('excluido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('excluido_em')->nullable();
            $table->text('motivo_exclusao')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('consulta_processual_registros');
    }
};

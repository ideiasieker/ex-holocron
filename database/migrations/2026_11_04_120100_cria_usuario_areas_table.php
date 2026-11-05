<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Áreas de cada usuário, ligadas manualmente pelo administrador.
 * - Membro da área: vê os processos da área.
 * - advogado_principal: responde pela área e pode concluir e reabrir as tarefas
 *   dos processos dela (núcleo D-44), mesmo sem o perfil de Advogado Principal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuario_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('area_id')->constrained('areas')->cascadeOnDelete();
            $table->boolean('advogado_principal')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'area_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuario_areas');
    }
};

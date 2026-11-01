<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aparência de cada usuário: cores personalizadas (nulo = tema atual). Voltar ao atual apaga as cores.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('preferencias_visuais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->json('cores')->nullable();
            $table->camposExclusao();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preferencias_visuais');
    }
};

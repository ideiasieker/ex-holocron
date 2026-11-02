<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Processos favoritos de cada usuário (aparecem em filtro próprio na lista e na ficha).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('processo_favorito', function (Blueprint $table) {
            $table->id();
            $table->foreignId('processo_id')->constrained('processos')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['processo_id', 'usuario_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processo_favorito');
    }
};

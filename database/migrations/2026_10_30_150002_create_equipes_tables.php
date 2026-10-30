<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Equipes cadastradas em Configurações e reutilizadas em casos e processos (D-64).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipes', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 80);
            $table->string('nome_busca', 80)->unique();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::create('equipe_usuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipe_id')->constrained('equipes')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['equipe_id', 'usuario_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipe_usuario');
        Schema::dropIfExists('equipes');
    }
};

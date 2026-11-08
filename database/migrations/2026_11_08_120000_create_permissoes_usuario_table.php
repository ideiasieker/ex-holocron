<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Exceções de permissão por usuário. "permitido" nulo segue o perfil; true libera; false remove.
 * "chave" é o módulo (ex.: financeiro) ou o item do menu (ex.: menu.configuracoes-usuarios).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissoes_usuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users');
            $table->string('chave', 120);
            $table->string('acao', 20);
            $table->boolean('permitido')->nullable();
            $table->timestamps();
            $table->camposExclusao();

            $table->unique(['usuario_id', 'chave', 'acao']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permissoes_usuario');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Matriz de permissões por perfil, módulo e ação (D35). Uma linha por
 * combinação; "permitido" liga e desliga sem apagar a linha.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissoes_perfil', function (Blueprint $table) {
            $table->id();
            $table->string('perfil', 30);
            $table->string('modulo', 40);
            $table->string('acao', 20);
            $table->boolean('permitido')->default(false);
            $table->timestamps();
            $table->camposExclusao();

            $table->unique(['perfil', 'modulo', 'acao']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permissoes_perfil');
    }
};

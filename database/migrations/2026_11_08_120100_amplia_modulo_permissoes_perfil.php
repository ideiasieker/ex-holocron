<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Itens do menu ganham chave própria ("menu.<item>"), que é maior que um módulo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permissoes_perfil', function (Blueprint $table) {
            $table->string('modulo', 120)->change();
        });
    }

    public function down(): void
    {
        Schema::table('permissoes_perfil', function (Blueprint $table) {
            $table->string('modulo', 40)->change();
        });
    }
};

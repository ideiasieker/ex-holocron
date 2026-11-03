<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dados de pessoa jurídica: inscrições, optante pelo Simples Nacional e cargo do contato na empresa.
 * Autorizado pelo administrador em 03/11/2026.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contatos', function (Blueprint $table) {
            $table->string('inscricao_estadual', 40)->nullable();
            $table->string('inscricao_municipal', 40)->nullable();
            $table->string('optante_simples', 4)->nullable();
            $table->string('cargo', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('contatos', function (Blueprint $table) {
            $table->dropColumn(['inscricao_estadual', 'inscricao_municipal', 'optante_simples', 'cargo']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tratamentos do contato (Sr., Sra., Dr. etc.): lista cadastrada pelo
 * administrador em Configurações (D-95, D38). O contato aponta para ela.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tratamentos', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 40);
            $table->string('nome_busca', 40)->unique();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::table('contatos', function (Blueprint $table) {
            $table->dropColumn('tratamento');
        });

        Schema::table('contatos', function (Blueprint $table) {
            $table->foreignId('tratamento_id')->nullable()->after('cpf_cnpj')->constrained('tratamentos')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('contatos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tratamento_id');
            $table->string('tratamento', 30)->nullable()->after('cpf_cnpj');
        });

        Schema::dropIfExists('tratamentos');
    }
};

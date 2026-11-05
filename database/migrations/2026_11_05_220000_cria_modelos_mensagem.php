<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modelos de mensagem com texto formatado (editor WYSIWYG, Trix), para disparos e respostas padrão.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modelos_mensagem', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 120);
            $table->string('nome_busca', 120)->unique();
            $table->string('assunto', 255)->nullable();
            $table->string('assunto_busca', 255)->nullable();
            $table->longText('corpo');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modelos_mensagem');
    }
};

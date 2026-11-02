<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lembretes de 24h enviados a clientes externos. Impede o reenvio do mesmo lembrete;
 * remarcação (outro horário) gera um novo registro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lembretes_enviados', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 20);
            $table->unsignedBigInteger('registro_id');
            $table->foreignId('contato_id')->constrained('contatos');
            $table->dateTime('inicio_registro');
            $table->string('email', 255);
            $table->dateTime('enviado_em');
            $table->timestamps();
            $table->camposExclusao();
            $table->unique(['tipo', 'registro_id', 'contato_id', 'inicio_registro'], 'lembretes_enviados_unico');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lembretes_enviados');
    }
};

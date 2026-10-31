<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Eventos da Agenda: reuniões e compromissos (núcleo D-33, D-77; decisão do
 * administrador em 30/10/2026, bloco C3). Vínculo opcional com processo,
 * caso ou atendimento (no máximo um). O agendamento do atendimento é um
 * evento ligado a ele (D-77).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos', function (Blueprint $table) {
            $table->id();
            $table->codigoPublico();
            $table->string('titulo');
            $table->string('titulo_busca')->index();
            $table->text('descricao')->nullable();
            $table->dateTime('inicio')->index();
            $table->dateTime('fim')->nullable();
            $table->boolean('dia_inteiro')->default(false);
            $table->string('local')->nullable();
            $table->string('link_meet')->nullable();
            $table->string('situacao', 20)->default('agendado')->index();
            $table->foreignId('processo_id')->nullable()->constrained('processos')->restrictOnDelete();
            $table->foreignId('caso_id')->nullable()->constrained('casos')->restrictOnDelete();
            $table->foreignId('atendimento_id')->nullable()->constrained('atendimentos')->restrictOnDelete();
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::create('evento_usuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['evento_id', 'usuario_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evento_usuario');
        Schema::dropIfExists('eventos');
    }
};

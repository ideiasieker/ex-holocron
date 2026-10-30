<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Timesheet (especificação 7.5; núcleo D-14): cada usuário lança só as
 * próprias horas, vinculadas a tarefa ou atividade, com referência a
 * processo ou caso. Um cronômetro ativo por usuário: cronometro_de recebe o
 * id do usuário enquanto o cronômetro corre e é único.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timesheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('tarefa_id')->nullable()->constrained('tarefas')->restrictOnDelete();
            $table->foreignId('processo_id')->nullable()->constrained('processos')->restrictOnDelete();
            $table->foreignId('caso_id')->nullable()->constrained('casos')->restrictOnDelete();
            $table->string('atividade');
            $table->dateTime('iniciado_em');
            $table->dateTime('encerrado_em')->nullable();
            $table->unsignedInteger('minutos')->nullable();
            $table->unsignedBigInteger('cronometro_de')->nullable()->unique();
            $table->timestamps();
            $table->camposExclusao();

            $table->index(['usuario_id', 'iniciado_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timesheets');
    }
};

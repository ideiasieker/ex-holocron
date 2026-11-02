<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Remove o Timesheet do sistema (decisão de 02/11/2026): tela, rotas, cronômetro
 * e tabela. A criação original fica em 2026_10_30_150015_create_timesheets_table.php.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('timesheets');
    }

    public function down(): void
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
};

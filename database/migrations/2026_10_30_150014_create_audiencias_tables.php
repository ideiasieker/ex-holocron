<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Audiência: entidade própria, não uma tarefa (modelo de dados 1.0, seção
 * 4.2; núcleo D-11, D-19, D-35, D-85a, D-86a). Vinculada a processo ou caso.
 * Audiência recorrente: cada ocorrência é um registro, ligado pela série.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audiencias', function (Blueprint $table) {
            $table->id();
            $table->codigoPublico();
            $table->foreignId('processo_id')->nullable()->constrained('processos')->restrictOnDelete();
            $table->foreignId('caso_id')->nullable()->constrained('casos')->restrictOnDelete();
            $table->string('tipo', 20);
            $table->dateTime('data_hora')->index();
            $table->string('modalidade', 20);
            $table->string('local')->nullable();
            $table->string('link')->nullable();
            $table->string('orgao')->nullable();
            $table->string('situacao', 20)->default('designada')->index();
            $table->text('resultado')->nullable();
            $table->text('observacoes')->nullable();
            $table->uuid('serie')->nullable()->index();
            // Redesignação: a nova audiência aponta para a anterior.
            $table->foreignId('audiencia_anterior_id')->nullable()->constrained('audiencias')->nullOnDelete();
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::create('audiencia_usuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audiencia_id')->constrained('audiencias')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['audiencia_id', 'usuario_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audiencia_usuario');
        Schema::dropIfExists('audiencias');
    }
};

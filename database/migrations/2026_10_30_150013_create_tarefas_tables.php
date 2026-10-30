<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tarefas (D06; núcleo D-42 a D-54, D-87 a D-89; especificação 7.4 e 8.1).
 * A data da tarefa é o "prazo da tarefa" (D42). Vínculo opcional com
 * processo, caso ou atendimento (no máximo um), e opcional com prazo.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Agrupador livre criado pelos usuários (D-49).
        Schema::create('listas_tarefas', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 80);
            $table->string('nome_busca', 80)->unique();
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::create('tarefas', function (Blueprint $table) {
            $table->id();
            $table->codigoPublico();
            $table->string('descricao');
            $table->string('descricao_busca')->index();
            $table->text('detalhes')->nullable();
            $table->date('data')->index();
            $table->foreignId('lista_id')->constrained('listas_tarefas')->restrictOnDelete();
            $table->string('prioridade', 20);
            $table->string('situacao', 20)->default('pendente')->index();
            $table->string('origem', 20)->default('manual');
            $table->foreignId('processo_id')->nullable()->constrained('processos')->restrictOnDelete();
            $table->foreignId('caso_id')->nullable()->constrained('casos')->restrictOnDelete();
            $table->foreignId('atendimento_id')->nullable()->constrained('atendimentos')->restrictOnDelete();
            $table->foreignId('prazo_id')->nullable()->constrained('prazos')->restrictOnDelete();
            // Histórico de tarefas em sequência: a nova aponta para a anterior (D-46).
            $table->foreignId('tarefa_anterior_id')->nullable()->constrained('tarefas')->nullOnDelete();
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('feita_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('feita_em')->nullable();
            $table->foreignId('concluida_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('concluida_em')->nullable();
            $table->foreignId('cancelada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cancelada_em')->nullable();
            $table->text('motivo_cancelamento')->nullable();
            $table->timestamps();
            $table->camposExclusao();
        });

        // Responsáveis: um ou vários (D-42, D-89).
        Schema::create('tarefa_usuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tarefa_id')->constrained('tarefas')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['tarefa_id', 'usuario_id']);
        });

        // Comentários em thread (especificação 8.1).
        Schema::create('tarefa_comentarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tarefa_id')->constrained('tarefas')->cascadeOnDelete();
            $table->foreignId('resposta_a_id')->nullable()->constrained('tarefa_comentarios')->nullOnDelete();
            $table->foreignId('autor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('texto');
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarefa_comentarios');
        Schema::dropIfExists('tarefa_usuario');
        Schema::dropIfExists('tarefas');
        Schema::dropIfExists('listas_tarefas');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prazo: registro único com a versão atual (especificação 7.4) e histórico
 * imutável de todas as versões em prazo_historico (D08). Recálculo gera nova
 * versão e nunca apaga a anterior. Responsável único, obrigatório.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prazos', function (Blueprint $table) {
            $table->id();
            $table->codigoPublico();
            // Uma publicação gera no máximo um prazo (núcleo D-09).
            $table->foreignId('publicacao_id')->nullable()->unique()->constrained('publicacoes')->restrictOnDelete();
            $table->foreignId('processo_id')->constrained('processos')->restrictOnDelete();
            $table->string('descricao');
            $table->string('tipo', 20);
            $table->date('data_inicio');
            $table->unsignedSmallInteger('dias');
            $table->string('tipo_contagem', 20);
            $table->date('data_fim')->index();
            $table->string('situacao', 20)->default('aberto')->index();
            $table->foreignId('responsavel_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('versao')->default(1);
            $table->timestamps();
            $table->camposExclusao();
        });

        // Cada versão do prazo, imutável (D08). A versão 1 também é gravada.
        Schema::create('prazo_historico', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prazo_id')->constrained('prazos')->restrictOnDelete();
            $table->unsignedInteger('versao');
            $table->date('data_inicio');
            $table->unsignedSmallInteger('dias');
            $table->string('tipo_contagem', 20);
            $table->date('data_fim');
            $table->foreignId('responsavel_id')->constrained('users')->restrictOnDelete();
            $table->text('motivo')->nullable();
            $table->foreignId('autor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('criado_em');

            $table->unique(['prazo_id', 'versao']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prazo_historico');
        Schema::dropIfExists('prazos');
    }
};

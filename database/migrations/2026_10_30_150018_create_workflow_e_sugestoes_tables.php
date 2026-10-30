<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fluxos de tarefas e sugestões (D10, D15; revisão 1.1, seção 7; núcleo
 * D-63b, D-106).
 *
 * - workflow_regras e workflow_acoes: o que fazer quando um evento acontece.
 *   Regras no banco, executadas pelo worker de fila.
 * - workflow_execucoes: registro de cada execução (determinístico e auditável).
 * - sugestoes_ia: o que a IA ou um fluxo sugere; nada vale sem confirmação
 *   humana. Prazo nunca é criado sozinho.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_regras', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('nome_busca')->index();
            $table->string('grupo', 20);
            $table->string('gatilho', 40)->index();
            $table->json('condicao')->nullable();
            $table->boolean('ativo')->default(true);
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('desativado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('desativado_em')->nullable();
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::create('workflow_acoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_regra_id')->constrained('workflow_regras')->cascadeOnDelete();
            $table->string('tipo', 30);
            $table->json('parametros');
            $table->unsignedSmallInteger('ordem');
            $table->timestamps();
            $table->camposExclusao();

            $table->unique(['workflow_regra_id', 'ordem']);
        });

        Schema::create('workflow_execucoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_regra_id')->constrained('workflow_regras')->restrictOnDelete();
            $table->string('gatilho', 40);
            $table->json('contexto');
            $table->json('resultado')->nullable();
            $table->text('erro')->nullable();
            $table->dateTime('executado_em');
            $table->timestamps();
        });

        Schema::create('sugestoes_ia', function (Blueprint $table) {
            $table->id();
            $table->codigoPublico();
            $table->morphs('referencia');
            $table->string('tipo', 20);
            $table->string('origem', 20);
            $table->text('conteudo');
            $table->json('dados_propostos')->nullable();
            $table->string('situacao', 20)->default('pendente')->index();
            $table->foreignId('revisado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('revisado_em')->nullable();
            $table->text('observacao_revisao')->nullable();
            // O que nasceu da sugestão aceita (ex.: o prazo criado pela pessoa).
            $table->nullableMorphs('resultado');
            $table->foreignId('workflow_execucao_id')->nullable()->constrained('workflow_execucoes')->nullOnDelete();
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sugestoes_ia');
        Schema::dropIfExists('workflow_execucoes');
        Schema::dropIfExists('workflow_acoes');
        Schema::dropIfExists('workflow_regras');
    }
};

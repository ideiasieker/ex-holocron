<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Atendimento: registro do que foi conversado com o contato (núcleo D-77 a
 * D-89; especificação 8.1). Pode originar um caso (D-69, D39).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atendimentos', function (Blueprint $table) {
            $table->id();
            $table->codigoPublico();
            $table->text('descricao');
            $table->dateTime('realizado_em')->nullable()->index();
            $table->string('modalidade', 20)->default('presencial');
            $table->string('link_meet')->nullable();
            $table->string('link_gravacao')->nullable();
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->string('resultado', 30)->nullable();
            $table->text('resultado_detalhe')->nullable();
            $table->text('poderes_procuracao')->nullable();
            $table->text('clausulas_contrato')->nullable();
            $table->timestamps();
            $table->camposExclusao();
        });

        // Contatos do atendimento; um é o principal para comunicações (D-78).
        Schema::create('atendimento_contato', function (Blueprint $table) {
            $table->id();
            $table->foreignId('atendimento_id')->constrained('atendimentos')->cascadeOnDelete();
            $table->foreignId('contato_id')->constrained('contatos')->restrictOnDelete();
            $table->boolean('principal')->default(false);
            $table->timestamps();

            $table->unique(['atendimento_id', 'contato_id']);
        });

        // Responsáveis pelo atendimento (D-88, D-89).
        Schema::create('atendimento_usuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('atendimento_id')->constrained('atendimentos')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['atendimento_id', 'usuario_id']);
        });

        // Proposta financeira versionada: guarda a enviada e a aceita (D-83, D-86).
        Schema::create('atendimento_propostas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('atendimento_id')->constrained('atendimentos')->cascadeOnDelete();
            $table->unsignedInteger('versao');
            $table->string('tipo_honorario', 20);
            $table->decimal('valor', 15, 2);
            $table->string('forma_pagamento')->nullable();
            $table->text('condicoes')->nullable();
            $table->foreignId('autor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('enviada_em')->nullable();
            $table->string('canal_envio', 20)->nullable();
            $table->dateTime('aceita_em')->nullable();
            $table->timestamps();
            $table->camposExclusao();

            $table->unique(['atendimento_id', 'versao']);
        });

        // Check-list de documentos solicitados (especificação 8.1).
        Schema::create('atendimento_documentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('atendimento_id')->constrained('atendimentos')->cascadeOnDelete();
            $table->string('nome');
            $table->string('situacao', 20)->default('solicitado');
            $table->timestamps();
            $table->camposExclusao();
        });

        // Registros adicionais, com data e autor (D-84).
        Schema::create('atendimento_registros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('atendimento_id')->constrained('atendimentos')->cascadeOnDelete();
            $table->foreignId('autor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('texto');
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atendimento_registros');
        Schema::dropIfExists('atendimento_documentos');
        Schema::dropIfExists('atendimento_propostas');
        Schema::dropIfExists('atendimento_usuario');
        Schema::dropIfExists('atendimento_contato');
        Schema::dropIfExists('atendimentos');
    }
};

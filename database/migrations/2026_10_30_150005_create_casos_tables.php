<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Caso: unidade de trabalho jurídico antes do processo (revisão 1.1 seção 3,
 * núcleo D-05, D-68 a D-76). Nasce de um atendimento ou direto (D-69, D39),
 * continua como caso ou vira processo (processo_id).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('casos', function (Blueprint $table) {
            $table->id();
            $table->codigoPublico();
            $table->foreignId('atendimento_id')->nullable()->constrained('atendimentos')->nullOnDelete();
            $table->foreignId('processo_id')->nullable()->unique()->constrained('processos')->restrictOnDelete();
            $table->text('descricao');
            $table->string('situacao', 20)->default('aberto')->index();
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->string('nivel_acesso', 20)->default('publico');
            $table->foreignId('equipe_id')->nullable()->constrained('equipes')->nullOnDelete();
            // A FK para regras_rateio entra na E5 (D17, D18).
            $table->unsignedBigInteger('regra_rateio_id')->nullable()->index();
            $table->dateTime('convertido_em')->nullable();
            $table->timestamps();
            $table->camposExclusao();
        });

        // Contatos do caso com a qualificação (D-68, D-72, D37).
        Schema::create('caso_contato', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caso_id')->constrained('casos')->cascadeOnDelete();
            $table->foreignId('contato_id')->constrained('contatos')->restrictOnDelete();
            $table->foreignId('qualificacao_id')->constrained('qualificacoes')->restrictOnDelete();
            $table->string('polo', 20)->nullable();
            $table->boolean('principal')->default(false);
            $table->timestamps();

            $table->unique(['caso_id', 'contato_id', 'qualificacao_id']);
        });

        // Responsáveis pelo caso.
        Schema::create('caso_usuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caso_id')->constrained('casos')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->string('papel', 40)->nullable();
            $table->timestamps();

            $table->unique(['caso_id', 'usuario_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caso_usuario');
        Schema::dropIfExists('caso_contato');
        Schema::dropIfExists('casos');
    }
};

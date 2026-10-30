<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Processo judicial ou extrajudicial (modelo de dados 1.0 seção 2.1,
 * revisão 1.1 seção 2, núcleo D-55 a D-67). O judicial exige número CNJ
 * válido e único (D09); o extrajudicial não tem CNJ (D-07, D-55).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('processos', function (Blueprint $table) {
            $table->id();
            $table->codigoPublico();
            $table->string('tipo', 20)->default('judicial');
            $table->string('numero_cnj', 20)->nullable()->unique();
            $table->string('tribunal', 30)->nullable()->index();
            $table->string('orgao_julgador')->nullable();
            $table->string('instancia', 20)->nullable();
            $table->foreignId('classe_id')->nullable()->constrained('classes_processuais')->restrictOnDelete();
            $table->foreignId('area_id')->constrained('areas')->restrictOnDelete();
            $table->string('tipo_acao')->nullable();
            $table->string('tipo_acao_busca')->nullable()->index();
            $table->string('assunto')->nullable();
            $table->text('objeto')->nullable();
            $table->decimal('valor_causa', 15, 2)->nullable();
            $table->string('situacao', 20)->default('ativo');
            $table->string('fase', 40)->nullable();
            $table->boolean('segredo_justica')->default(false);
            $table->date('data_distribuicao')->nullable();
            $table->string('nivel_acesso', 20)->default('publico');
            $table->foreignId('equipe_id')->nullable()->constrained('equipes')->nullOnDelete();
            // A FK para regras_rateio entra na E5, quando a tabela existir (D17, D18).
            $table->unsignedBigInteger('regra_rateio_id')->nullable()->index();
            $table->string('codigo_pasta', 30)->nullable()->index();
            $table->timestamps();
            $table->camposExclusao();
        });

        // Contatos do processo com a qualificação (D-56, D37).
        Schema::create('processo_contato', function (Blueprint $table) {
            $table->id();
            $table->foreignId('processo_id')->constrained('processos')->cascadeOnDelete();
            $table->foreignId('contato_id')->constrained('contatos')->restrictOnDelete();
            $table->foreignId('qualificacao_id')->constrained('qualificacoes')->restrictOnDelete();
            $table->string('polo', 20)->nullable();
            $table->boolean('principal')->default(false);
            $table->boolean('veio_da_consulta_publica')->default(false);
            $table->timestamps();

            $table->unique(['processo_id', 'contato_id', 'qualificacao_id']);
        });

        // Responsáveis pelo processo, com papel livre (D-63, D-65).
        Schema::create('processo_usuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('processo_id')->constrained('processos')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->string('papel', 40)->nullable();
            $table->timestamps();

            $table->unique(['processo_id', 'usuario_id']);
        });

        // Advogados do processo: do escritório (usuario_id) ou externos, pela OAB (modelo 1.0, seção 2.5).
        Schema::create('advogados_vinculados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('processo_id')->constrained('processos')->cascadeOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('nome_externo')->nullable();
            $table->string('oab_numero', 20)->nullable();
            $table->string('oab_uf', 2)->nullable();
            $table->string('lado', 20);
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advogados_vinculados');
        Schema::dropIfExists('processo_usuario');
        Schema::dropIfExists('processo_contato');
        Schema::dropIfExists('processos');
    }
};

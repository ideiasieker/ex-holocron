<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Publicação: fato bruto coletado de fonte externa, nunca interpretado como
 * prazo (modelo de dados 1.0, seções 3.1 e 3.2; núcleo D-102 a D-111).
 *
 * Deduplicação: hash do conteúdo + tribunal + (processo ou número bruto),
 * gravada em chave_deduplicacao, única.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publicacoes', function (Blueprint $table) {
            $table->id();
            $table->codigoPublico();
            $table->string('fonte', 20);
            $table->string('id_externo')->nullable();
            $table->char('hash_conteudo', 64);
            $table->string('tribunal', 30);
            $table->string('numero_processo_bruto', 40)->nullable()->index();
            $table->foreignId('processo_id')->nullable()->constrained('processos')->restrictOnDelete();
            $table->string('chave_deduplicacao')->unique();
            $table->string('orgao')->nullable();
            $table->string('tipo_ato')->nullable();
            $table->date('data_disponibilizacao')->nullable()->index();
            $table->date('data_publicacao')->nullable();
            $table->longText('conteudo')->nullable();
            $table->json('dados_estruturados')->nullable();
            $table->dateTime('coletado_em');
            $table->string('vinculo', 20)->default('pendente')->index();
            $table->string('situacao', 20)->default('nao_tratada')->index();
            $table->foreignId('tratada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('tratada_em')->nullable();
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publicacoes');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Financeiro e rateio (modelo de dados 1.0 seção 5; revisão 1.1 seções 4 e
 * 5; D11 a D25; núcleo D-112 a D-119).
 *
 * - regras_rateio e itens: como dividir. Soma dos percentuais = 100,
 *   conferida pelo serviço App\Services\RegrasRateio.
 * - lancamentos: o fato. Honorário sem regra de rateio não é pago (D19).
 * - lancamento_rateio: resultado congelado no lançamento (D07). Mudança de
 *   regra só afeta lançamentos futuros.
 * - bloqueios_honorario e valores_retidos: atraso bloqueia honorários,
 *   que ficam retidos e são pagos na liberação (D20 a D25).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regras_rateio', function (Blueprint $table) {
            $table->id();
            $table->codigoPublico();
            $table->string('nome');
            $table->string('nome_busca')->index();
            $table->string('escopo', 20);
            $table->foreignId('area_id')->nullable()->constrained('areas')->restrictOnDelete();
            $table->date('vigencia_inicio');
            $table->date('vigencia_fim')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::create('regras_rateio_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regra_rateio_id')->constrained('regras_rateio')->cascadeOnDelete();
            $table->string('beneficiario_tipo', 20);
            $table->unsignedBigInteger('beneficiario_id');
            $table->decimal('percentual', 5, 2);
            $table->string('papel', 40)->nullable();
            $table->timestamps();

            $table->unique(['regra_rateio_id', 'beneficiario_tipo', 'beneficiario_id'], 'regras_rateio_itens_beneficiario_unique');
        });

        Schema::create('lancamentos', function (Blueprint $table) {
            $table->id();
            $table->codigoPublico();
            $table->string('tipo', 20);
            $table->boolean('honorario')->default(false)->index();
            $table->string('categoria', 60)->nullable();
            $table->string('descricao');
            $table->decimal('valor', 15, 2);
            $table->date('data_competencia')->index();
            $table->date('data_vencimento')->nullable()->index();
            $table->date('data_pagamento')->nullable();
            $table->string('situacao', 30)->default('previsto')->index();
            $table->foreignId('processo_id')->nullable()->constrained('processos')->restrictOnDelete();
            $table->foreignId('caso_id')->nullable()->constrained('casos')->restrictOnDelete();
            $table->foreignId('area_id')->nullable()->constrained('areas')->restrictOnDelete();
            $table->foreignId('contato_id')->nullable()->constrained('contatos')->restrictOnDelete();
            $table->foreignId('regra_rateio_id')->nullable()->constrained('regras_rateio')->restrictOnDelete();
            $table->string('origem', 30)->default('manual');
            $table->string('idempotency_key')->nullable()->unique();
            // Parcelamento: as parcelas do mesmo honorário compartilham o grupo (núcleo D-119).
            $table->uuid('grupo_parcelamento')->nullable()->index();
            $table->unsignedSmallInteger('parcela')->nullable();
            $table->unsignedSmallInteger('total_parcelas')->nullable();
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('pagamento_informado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('pagamento_informado_em')->nullable();
            $table->foreignId('pagamento_aprovado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('pagamento_aprovado_em')->nullable();
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::create('lancamento_rateio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lancamento_id')->constrained('lancamentos')->restrictOnDelete();
            $table->foreignId('regra_rateio_id')->constrained('regras_rateio')->restrictOnDelete();
            $table->string('beneficiario_tipo', 20);
            $table->unsignedBigInteger('beneficiario_id');
            $table->decimal('percentual_aplicado', 5, 2);
            $table->decimal('valor_aplicado', 15, 2);
            $table->string('situacao', 20)->default('previsto')->index();
            $table->dateTime('congelado_em');
            $table->dateTime('pago_em')->nullable();
            $table->timestamps();

            $table->index(['beneficiario_tipo', 'beneficiario_id']);
        });

        Schema::create('bloqueios_honorario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->string('motivo', 30);
            $table->morphs('referencia');
            $table->foreignId('processo_id')->nullable()->constrained('processos')->nullOnDelete();
            // Preenchida enquanto o bloqueio está ativo: uma pendência ativa por usuário e referência.
            $table->string('pendencia_ativa')->nullable()->unique();
            $table->dateTime('liberado_em')->nullable();
            $table->foreignId('liberado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->text('observacao_liberacao')->nullable();
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::create('valores_retidos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lancamento_rateio_id')->unique()->constrained('lancamento_rateio')->restrictOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->decimal('valor', 15, 2);
            $table->json('processos_ids')->nullable();
            $table->dateTime('liberado_em')->nullable();
            $table->dateTime('pago_em')->nullable();
            $table->timestamps();
            $table->camposExclusao();
        });

        // Agora que regras_rateio existe, casos e processos ganham a chave estrangeira (D17, D18).
        Schema::table('casos', function (Blueprint $table) {
            $table->foreign('regra_rateio_id')->references('id')->on('regras_rateio')->restrictOnDelete();
        });

        Schema::table('processos', function (Blueprint $table) {
            $table->foreign('regra_rateio_id')->references('id')->on('regras_rateio')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('processos', function (Blueprint $table) {
            $table->dropForeign(['regra_rateio_id']);
        });

        Schema::table('casos', function (Blueprint $table) {
            $table->dropForeign(['regra_rateio_id']);
        });

        Schema::dropIfExists('valores_retidos');
        Schema::dropIfExists('bloqueios_honorario');
        Schema::dropIfExists('lancamento_rateio');
        Schema::dropIfExists('lancamentos');
        Schema::dropIfExists('regras_rateio_itens');
        Schema::dropIfExists('regras_rateio');
    }
};

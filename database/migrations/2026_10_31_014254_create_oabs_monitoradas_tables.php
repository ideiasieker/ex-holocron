<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * OABs monitoradas nos canais de publicação (especificação 8.1; decisão do
 * administrador em 30/10/2026, item 40 das divergências da Fase 3):
 *
 * - users.oab_numero e oab_uf: a inscrição do advogado do escritório.
 * - oabs_monitoradas: advogado do escritório (usuario_id, OAB vem do
 *   cadastro do usuário), advogado de fora ou sociedade de advogados (OAB
 *   gravada aqui).
 * - oab_monitorada_usuario: quem recebe as publicações de cada OAB.
 * - publicacao_oab: por qual OAB a publicação foi encontrada (a coleta é da
 *   Fase 4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('oab_numero', 20)->nullable()->after('email');
            $table->string('oab_uf', 2)->nullable()->after('oab_numero');
        });

        Schema::create('oabs_monitoradas', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 20);
            $table->foreignId('usuario_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('nome')->nullable();
            $table->string('oab_numero', 20)->nullable();
            $table->string('oab_uf', 2)->nullable();
            $table->boolean('ativo')->default(true);
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::create('oab_monitorada_usuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('oab_monitorada_id')->constrained('oabs_monitoradas')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['oab_monitorada_id', 'usuario_id']);
        });

        Schema::create('publicacao_oab', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publicacao_id')->constrained('publicacoes')->cascadeOnDelete();
            $table->foreignId('oab_monitorada_id')->constrained('oabs_monitoradas')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['publicacao_id', 'oab_monitorada_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publicacao_oab');
        Schema::dropIfExists('oab_monitorada_usuario');
        Schema::dropIfExists('oabs_monitoradas');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['oab_numero', 'oab_uf']);
        });
    }
};

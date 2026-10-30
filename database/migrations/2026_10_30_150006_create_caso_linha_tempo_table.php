<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Histórico do caso (linha do tempo): abertura, conversão em processo e
 * demais eventos, com quem fez, data e hora (D40). Também registra quem
 * converteu o caso (convertido_por).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caso_linha_tempo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caso_id')->constrained('casos')->cascadeOnDelete();
            $table->string('tipo', 40)->index();
            $table->text('descricao');
            $table->json('dados')->nullable();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('ocorrido_em')->index();
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::table('casos', function (Blueprint $table) {
            $table->foreignId('convertido_por')->nullable()->after('convertido_em')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('casos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('convertido_por');
        });

        Schema::dropIfExists('caso_linha_tempo');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Testemunhas dos contratos: quem pode ser testemunha, a assinatura PNG (disco privado) e as duas padrão do escritório.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('testemunha')->default(false);
            $table->string('assinatura_caminho', 255)->nullable();
        });

        Schema::table('escritorio_dados', function (Blueprint $table) {
            $table->json('testemunhas_padrao')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['testemunha', 'assinatura_caminho']);
        });

        Schema::table('escritorio_dados', function (Blueprint $table) {
            $table->dropColumn('testemunhas_padrao');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2FA TOTP obrigatório: segredo criptografado, códigos de recuperação com
 * hash e o último passo de tempo usado, para o mesmo código não valer duas vezes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('dois_fatores_segredo')->nullable()->after('ativo');
            $table->json('dois_fatores_codigos_recuperacao')->nullable()->after('dois_fatores_segredo');
            $table->timestamp('dois_fatores_confirmado_em')->nullable()->after('dois_fatores_codigos_recuperacao');
            $table->unsignedBigInteger('dois_fatores_ultimo_passo')->nullable()->after('dois_fatores_confirmado_em');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'dois_fatores_segredo',
                'dois_fatores_codigos_recuperacao',
                'dois_fatores_confirmado_em',
                'dois_fatores_ultimo_passo',
            ]);
        });
    }
};

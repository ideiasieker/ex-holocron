<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Perfil do usuário (os seis papéis do contexto v0.2, seção 7.1) e a
 * dispensa do 2FA concedida pelo administrador (D33).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('perfil', 30)->default('atendimento')->index()->after('email');
            $table->boolean('dois_fatores_dispensado')->default(false)->after('dois_fatores_ultimo_passo');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['perfil']);
            $table->dropColumn(['perfil', 'dois_fatores_dispensado']);
        });
    }
};

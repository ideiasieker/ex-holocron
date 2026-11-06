<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Credenciais da API do WhatsApp Business (modo coexistência). Um único registro, com token e segredo criptografados.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_configuracoes', function (Blueprint $table) {
            $table->id();
            $table->string('numero_exibicao', 30)->nullable();
            $table->string('phone_number_id', 64)->nullable();
            $table->string('waba_id', 64)->nullable();
            $table->text('access_token')->nullable();
            $table->text('app_secret')->nullable();
            $table->string('verify_token', 128)->nullable();
            $table->string('modo', 20)->default('coexistencia');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_configuracoes');
    }
};

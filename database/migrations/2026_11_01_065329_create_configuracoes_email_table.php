<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Configuração do e-mail transacional do escritório (cópias das notificações). Uma linha só.
 * A senha fica criptografada no banco.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuracoes_email', function (Blueprint $table) {
            $table->id();
            $table->string('servidor', 255)->nullable();
            $table->unsignedSmallInteger('porta')->nullable();
            $table->string('criptografia', 10)->default('tls');
            $table->string('usuario', 255)->nullable();
            $table->text('senha')->nullable();
            $table->string('remetente_endereco', 255)->nullable();
            $table->string('remetente_nome', 255)->nullable();
            $table->boolean('ativo')->default(false);
            $table->camposExclusao();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuracoes_email');
    }
};

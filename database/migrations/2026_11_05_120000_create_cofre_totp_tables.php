<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Authenticator (D63): contas de acesso a sistemas de terceiros, com o segredo TOTP criptografado,
 * e quem recebeu compartilhamento de cada uma.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cofre_totp_contas', function (Blueprint $table) {
            $table->id();
            $table->codigoPublico();
            $table->string('titulo', 150);
            $table->string('emissor', 150)->nullable();
            $table->string('conta', 190)->nullable();
            $table->text('segredo');
            $table->unsignedTinyInteger('digitos')->default(6);
            $table->unsignedSmallInteger('periodo')->default(30);
            $table->string('algoritmo', 10)->default('sha1');
            $table->foreignId('criado_por')->constrained('users');
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::create('cofre_totp_conta_usuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conta_id')->constrained('cofre_totp_contas')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('concedido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['conta_id', 'usuario_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cofre_totp_conta_usuario');
        Schema::dropIfExists('cofre_totp_contas');
    }
};

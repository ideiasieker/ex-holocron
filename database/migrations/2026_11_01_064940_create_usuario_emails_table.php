<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * E-mails de cada usuário além do de acesso. Os pessoais podem receber cópia das notificações.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuario_emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $table->string('email', 255);
            $table->string('tipo', 20)->default('pessoal');
            $table->boolean('receber_copia')->default(false);
            $table->timestamps();
            $table->camposExclusao();
            $table->unique(['usuario_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuario_emails');
    }
};

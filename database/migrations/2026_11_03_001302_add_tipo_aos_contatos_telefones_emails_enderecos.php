<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tipo de telefone, e-mail e endereço de cada contato, vindos das listas configuráveis (autorizado em 03/11/2026).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contato_telefones', function (Blueprint $table) {
            $table->foreignId('tipo_telefone_id')->nullable()->after('contato_id')->constrained('tipos_telefone')->nullOnDelete();
        });

        Schema::table('contato_emails', function (Blueprint $table) {
            $table->foreignId('tipo_email_id')->nullable()->after('contato_id')->constrained('tipos_email')->nullOnDelete();
        });

        Schema::table('contato_enderecos', function (Blueprint $table) {
            $table->foreignId('tipo_endereco_id')->nullable()->after('contato_id')->constrained('tipos_endereco')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('contato_telefones', fn (Blueprint $table) => $table->dropConstrainedForeignId('tipo_telefone_id'));
        Schema::table('contato_emails', fn (Blueprint $table) => $table->dropConstrainedForeignId('tipo_email_id'));
        Schema::table('contato_enderecos', fn (Blueprint $table) => $table->dropConstrainedForeignId('tipo_endereco_id'));
    }
};

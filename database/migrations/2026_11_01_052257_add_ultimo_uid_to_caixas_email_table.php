<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Último UID do IMAP já sincronizado em cada caixa, para buscar só o que chegou depois.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('caixas_email', function (Blueprint $table) {
            $table->unsignedBigInteger('ultimo_uid')->nullable()->after('sincronizado_em');
        });
    }

    public function down(): void
    {
        Schema::table('caixas_email', function (Blueprint $table) {
            $table->dropColumn('ultimo_uid');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Documento gerado avulso, por cliente (declarações de hipossuficiência e de residência): sem contrato.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documentos_gerados', function (Blueprint $table) {
            $table->foreignId('contrato_id')->nullable()->change();
            $table->foreignId('contato_id')->nullable()->after('contrato_id')->constrained('contatos')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('documentos_gerados', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contato_id');
        });
    }
};

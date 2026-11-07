<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Caminho da foto do contato no storage privado (nunca a imagem em si).
     */
    public function up(): void
    {
        Schema::table('contatos', function (Blueprint $table): void {
            $table->string('foto_caminho')->nullable()->after('codigo_pasta');
        });
    }

    public function down(): void
    {
        Schema::table('contatos', function (Blueprint $table): void {
            $table->dropColumn('foto_caminho');
        });
    }
};

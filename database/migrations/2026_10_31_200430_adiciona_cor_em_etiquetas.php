<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cor da etiqueta, como no Astrea (pedido do administrador em 31/10/2026).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('etiquetas', function (Blueprint $table) {
            $table->string('cor', 7)->default('#8A8444')->after('nome_busca');
        });
    }

    public function down(): void
    {
        Schema::table('etiquetas', function (Blueprint $table) {
            $table->dropColumn('cor');
        });
    }
};

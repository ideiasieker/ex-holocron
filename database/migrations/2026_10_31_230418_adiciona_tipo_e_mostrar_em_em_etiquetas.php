<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tipo da etiqueta (área, pasta, pessoa, equipe) e "Mostrar em" (onde ela pode ser usada),
 * como no Astrea. Mostrar em nulo significa todos os tipos de registro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('etiquetas', function (Blueprint $table) {
            $table->string('tipo', 20)->default('geral')->after('cor');
            $table->json('mostrar_em')->nullable()->after('tipo');
        });
    }

    public function down(): void
    {
        Schema::table('etiquetas', function (Blueprint $table) {
            $table->dropColumn(['tipo', 'mostrar_em']);
        });
    }
};

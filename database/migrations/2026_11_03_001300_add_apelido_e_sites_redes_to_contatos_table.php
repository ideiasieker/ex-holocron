<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ficha de pessoa física: apelido e lista de sites e redes sociais (autorizado pelo administrador em 03/11/2026).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contatos', function (Blueprint $table) {
            $table->string('apelido', 100)->nullable()->after('nome');
            $table->json('sites_redes')->nullable()->after('apelido');
        });
    }

    public function down(): void
    {
        Schema::table('contatos', function (Blueprint $table) {
            $table->dropColumn(['apelido', 'sites_redes']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cores da agenda do escritório (valem para todos os usuários). Autorizado pelo administrador em 03/11/2026.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('escritorio_dados', function (Blueprint $table) {
            $table->json('cores_agenda')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('escritorio_dados', function (Blueprint $table) {
            $table->dropColumn('cores_agenda');
        });
    }
};

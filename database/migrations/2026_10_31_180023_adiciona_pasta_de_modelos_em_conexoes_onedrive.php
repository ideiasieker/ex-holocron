<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pasta de modelos de documentos escolhida pelo administrador em
 * Configurações › Integrações › OneDrive (Documentos › Modelos).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conexoes_onedrive', function (Blueprint $table) {
            $table->string('modelos_item_id')->nullable()->after('raiz_caminho');
            $table->string('modelos_caminho')->nullable()->after('modelos_item_id');
        });
    }

    public function down(): void
    {
        Schema::table('conexoes_onedrive', function (Blueprint $table) {
            $table->dropColumn(['modelos_item_id', 'modelos_caminho']);
        });
    }
};
